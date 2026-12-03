<?php
// This file is part of Moogwai - private project

namespace app_mintl;

use stdClass;
use Exception;
use moogwai_url;
use moogwai_backoffice\exceptions\MoogwaiException;
use app_mintl\ProcessStep;
use app_mintl\ProcessQueue;
use app_mintl\exceptions\MintlFatalException;
use app_mintl\exceptions\MintlTemporaryException;
use moogwai_backoffice\core\output\templatable;
use moogwai_backoffice\core\output\renderer_base;
use app_mintl\context\context_area;
use moogwai_backoffice\utilities\html_writer;
use moogwai_backoffice\utilities\action_menu;
use moogwai_backoffice\utilities\action_menu_link;
use moogwai_backoffice\utilities\action_link;
use moogwai_backoffice\utilities\pix_icon;

/**
 * A process task is the memory representation of a task being scheduled
 * in the process queue.
 */
class ProcessTask extends DBObject implements templatable {

    /** @var DB storage table name. Needed for "save" operation  */
    public static $table = 'app_mintl_process_task';

    /** @var the step we are executing */
    protected $currentstep;

    /** @var the queue we are in */
    protected $queue;

    /** @var the area we are processing */
    protected $area;

    /** @var the steps of the task indexed by id */
    protected $steps;

    /** @var how long we are running */
    protected $runningtime;

    /**
     *
     */
    protected function __construct($idorrecord, $light = false) {

        parent::__construct($idorrecord, 'app_mintl_process_task');

        if (!$this->record->id) {
            $this->record->areaid = 0;
            $this->record->state = 'init';
            $this->record->steps = 0;
            $this->record->currentstepid = 0;
            $this->record->progress = 0;
            $this->record->globalprogress = 0;
            $this->record->timestarted = 0;
            $this->record->timelastactivity = 0;
        }

        if (!$light) {
            $this->load();
        }
    }

    /**
     * Rehydrates the object with all references.
     */
    public function load() {
        if (!$this->islight) {
            return; // Already loaded.
        }

        $this->queue = ProcessQueue::instance(true); // Get a light queue.

        if ($this->record->id) {

            $this->steps = ProcessStep::get_instances(['taskid' => $this->record->id], true, '', '*', 0, '');

            foreach ($this->steps as $step) {
                $step->set_task($this);
            }

            if ($this->record->currentstepid > 0) {
                $this->currentstep = ProcessStep::instance($this->record->currentstepid, true);
            }
        } else {
            $this->steps = [];
            $this->currentstep = 0;
        }

        if ($this->record->areaid) {
            $this->area = Area::instance($this->record->areaid, true);
        }

        $this->islight = false;
    }

    /**
     * Get an instance of the task, or build an instance in memory from DB.
     */
    public static function instance($idorrecord, $light = false) {
        static $TASKS = [];

        global $DB;

        if (is_object($idorrecord)) {
            $id = $idorrecord->id;
        } else {
            $id = $idorrecord;
        }

        if (!array_key_exists($id, $TASKS)) {
            $TASKS[$id] = new ProcessTask($id, $light);
        }

        // As object might have been built light already, we need
        // to recheck the lightweight request.
        if ($TASKS[$id]->islight && !$light) {
            $TASKS[$id]->load();
        }

        return $TASKS[$id];

    }

    /**
     * get instance of tasks
     */
    public static function get_instances($filter = [], $light = false, $order = '',
                                             $fields = '*', $limitfrom = 0, $limitnum = '') {
        return parent::_get_instances('app_mintl_process_task', $filter, $light, $order, $fields, $limitfrom, $limitnum);
    }

    /**
     * add a step to a task
     */
    public function add_step(step_base $step) {
        $this->steps[] = $step;
        $step->set_task($this); 
        $this->steps++;
    }

    /**
     * remove a step
     */
    public function remove_step($ix) {
        unset($this->steps[$ix]);
        $this->steps--;
    }

    public function export_for_template(renderer_base $renderer) {
        static $countryflagsapi;

        if (is_null($countryflagsapi)) {
            $countryflagsapi = new CountryFlagApi();
        }

        $str = get_string_manager();

        $template = new StdClass();
        $langcode = $this->get_langcode();
        $template->id = $this->id;
        $template->langflagurl = $countryflagsapi->get_cached_flag_url($langcode);
        $template->lang = $str->get_lang_name($langcode);
        $template->name = get_string("areatask", 'app_mintl');
        $statestr = get_string('taskstate'.$this->state, 'app_mintl');
        $template->statecode = $this->state;
        $template->stateicon = $renderer->pix_icon($this->state, $statestr, 'app_mintl');
        $template->state = $statestr;
        foreach ($this->steps as $step) {
            $template->steps[] = $step->export_for_template($renderer);
        }

        $cmds = '';
        $context = context_area::instance($this->area->id);
        // No action menu here. Straight command icons.
        if (has_capability('app/mintl:managestrings', $context)) {
            $deleteurl = new moogwai_url('/app/mintl/processqueue.php', ['what' => 'delete', 'taskid' => $this->id, 'sesskey' => sesskey()]);
            $pixicon = new pix_icon('t/delete', get_string('delete'), 'core');
            $cmds = html_writer::link($deleteurl, $renderer->render($pixicon), ['title' => get_string('delete'), 'class' => 'icon']);

            if ($this->state == 'running') {
                $pauseurl = new moogwai_url('/app/mintl/processqueue.php', ['what' => 'pause', 'taskid' => $this->id, 'sesskey' => sesskey()]);
                $pixicon = html_writer::tag('i', '', ['class' => 'fa fa-pause', 'title' => get_string('pause', 'app_mintl')]);
                $cmds .= ' '.html_writer::link($pauseurl, $pixicon, ['class' => 'icon']);
            } else {
                $resumeurl = new moogwai_url('/app/mintl/processqueue.php', ['what' => 'resume', 'taskid' => $this->id, 'sesskey' => sesskey()]);
                if ($this->state == 'init') {
                    $resumestr = get_string('start', 'app_mintl');
                } else {
                    $resumestr = get_string('resume', 'app_mintl');
                }
                $pixicon = html_writer::tag('i', '', ['class' => 'fa fa-play', 'title' => $resumestr]);
                $cmds .= ' '.html_writer::link($resumeurl, $pixicon, ['class' => 'icon']);
            }
        }
        $template->commands = $cmds;

        return $template;
    }

    public function get_langcode() {
        if ($this->islight) {
            $this->load();
        }

        return $this->area->lang;
    }

    /**
     * A variant is a variation of a distribution.
     */
    public function get_variant() {
        if ($this->islight) {
            $this->load();
        }

        return '';
    }

    public static function get_task_templates() {
        $templates = [];
        $templates['langinit'] = get_string('tasklanginit', 'app_mintl');
        $templates['langrebuild'] = get_string('tasklangrebuild', 'app_mintl');
        $templates['langcompileandrebuild'] = get_string('tasklangcompileandrebuild', 'app_mintl');
        return $templates;
    }

    public function get_queue() {
        return $this->queue;
    }

    public function set_queue($queue) {
        $this->queue = $queue;
    }

    public function set_state($state) {
        $this->state = $state;
        $this->save();
    }

    /**
     * Sets the task in running mode.
     */
    public function start() {
        $this->record->state = 'running';
        $this->timestarted = time();
        $this->save();
    }

    /**
     * To be called asynchronously by a croned rotating task.
     */
    public function run() {
        $current = $this->currentstep;
        if ($this->record->state == 'running') {
            try {
                do {
                    $this->currentstep->process();
                    $this->next_step();
                } while (!$this->finished());
                $this->set_state('complete');
                $this->timelastactivity = time();
                $this->save();
            } catch (Exception $ex) {
                if ($ex instanceof MintlFatalException) {
                    $this->record->state = 'failed';
                } else if ($ex instanceof MintlTemporaryException) {
                    $this->record->state = 'paused';
                } else {
                    throw $ex;
                }
                $this->timelastactivity = time();
                $this->save();
            }
        }
    }

    public function finished() {
        global $DB;

        $laststepid = $DB->get_field('app_mintl_process_step', 'MAX(id)', ['taskid' => $this->id], 'id');
        $laststepprogress =  $DB->get_field('app_mintl_process_step', 'progress', ['id' => $laststepid]);
        return ($laststepprogress == 100);
    }

    /**
     * Sets the task in idle mode.
     */
    public function stop() {
        $this->record->state = 'paused';
    }

    /**
     * Process it in db for lighter footprint
     */
    public function update_progress() {
        global $DB;

        $numsteps = $DB->count_records('app_mintl_process_step', ['taskid' => $this->id]);
        $overalprogress = $DB->get_field(ProcessStep::$table, 'SUM(progress)', ['taskid' => $this->id]);
        $this->globalprogress = $overalprogress / $numsteps;
        $this->save();
    }

    /**
     * Update task to put next available step as active.
     */
    public function next_step() {
        global $DB;

        $select = " taskid = :taskid  AND id > :currentstepid ";
        $params = ['taskid' => $this->id, 'currentstepid' => $this->currentstepid];
        $nextsteps = $DB->get_records_select(ProcessStep::$table, $select, $params, 'id', '*', 0, 1);
        if ($nextsteps) {
            $nextstepid = array_shift($nextsteps)->id;
            if ($nextstepid) {
                // If not last to play.
                $this->currentstepid = $nextstepid;
            }
            $this->save();
        }

        if (!$this->islight) {
            $this->currentstep = ProcessStep::instance($this->record->currentstepid, true);
        }
    }

    /**
     * Area object accessor.
     */
    public function get_area() {
        if (is_null($this->area)) {
            $this->load();
        }
        return $this->area;
    }

    /**
     * @todo : rewrite decoupling from DB
     */
    public function update_area() {
        global $DB;

        $params = ['lang' => $this->get_langcode()];
        $stringscount = $DB->count_records('app_mintl_component_string', $params);
        $DB->set_field('app_mintl_area', 'stringscount', $stringscount, ['id' => $this->areaid]);

        $params = ['lang' => $this->get_langcode(), 'source' => 'source'];
        $sourcecount = $DB->count_records('app_mintl_component_string', $params);
        $DB->set_field('app_mintl_area', 'sourcecount', $sourcecount, ['id' => $this->areaid]);

        $params = ['lang' => $this->get_langcode(), 'source' => 'ai'];
        $iacount = $DB->count_records('app_mintl_component_string', $params);
        $DB->set_field('app_mintl_area', 'iacount', $iacount, ['id' => $this->areaid]);

        $params = ['lang' => $this->get_langcode(), 'source' => 'contrib'];
        $contribcount = $DB->count_records('app_mintl_component_string', $params);
        $DB->set_field('app_mintl_area', 'contribcount', $contribcount, ['id' => $this->areaid]);

        $DB->set_field('app_mintl_area', 'timemodified', time(), ['id' => $this->areaid]);
    }
}