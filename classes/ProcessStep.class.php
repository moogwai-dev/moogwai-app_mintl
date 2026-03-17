<?php
// This file is part of Moogwai - private project

namespace app_mintl;

use stdClass;
use moogwai_url;
use moogwai_backoffice\exceptions\MoogwaiException;
use app_mintl\steps\step_base;
use app_mintl\steps\get_missings_step;
use app_mintl\context\context_area;
use moogwai_backoffice\core\output\templatable;
use moogwai_backoffice\core\output\renderer_base;
use moogwai_backoffice\utilities\html_writer;

/**
 * the DB representation of a single step into a Mintl task.
 * A single step performs one single atomic operation.
 */
class ProcessStep extends DBObject implements templatable {

    /** @var DB storage table name. Needed for "save" operation */
    public static $table = 'app_mintl_process_step';

    protected $task;

    protected step_base $step; // The effective step class that this DB object represents.

    /**
     * Constructor.
     * @param mixed $idorrecord
     * @param bool $light
     */
    protected function __construct($idorrecord, $light = true) {
        parent::__construct($idorrecord, 'app_mintl_process_step');

        if (!$this->record->id) {
            $this->record->taskid = 0;
            $this->record->stepclass = null;
            $this->record->progress = 0;
            $this->record->timestarted = 0;
            $this->record->timelastactivity = 0;
        }

        if (!$light) {
            $this->load();
        }
    }

    /**
     * Hydrates a light object with reference to other objects.
     * Hydrates task from caller or from record ref id.
     */
    protected function load() {

        if (!$this->islight) {
            return; // Already loaded.
        }

        if ($this->record->taskid > 0) {
            $this->task = ProcessTask::instance($this->record->taskid, false);
        }

        if (!empty($this->record->stepclass)) {
            $fullstepclass = '\\app_mintl\\steps\\'.$this->record->stepclass;
            $this->step = new $fullstepclass($this->task);
            $this->step->set_process_step($this);
        }

        $this->islight = false;
    }

    /** 
     * Get an instance or build it in memory.
     * @param int $id;
     * @param bool $light if false, build all object refs.r
     */
    public static function instance($idorrecord, $light = false) {
        static $STEPS = [];

        global $DB;

        if (is_object($idorrecord)) {
            $id = $idorrecord->id;
        } else {
            $id = $idorrecord;
        }

        if ($id == 0) {
            // In that case we need to forge a new instance.
            return new ProcessStep(0, true);
        }

        if (!array_key_exists($id, $STEPS)) {
            $STEPS[$id] = new ProcessStep($id, $light);
        }

        return $STEPS[$id];

    }

    /**
     * Get instance of steps
     */
    public static function get_instances($filter = [], $light = false, $order = '',
                                             $fields = '*', $limitfrom = 0, $limitnum = '') {
        return parent::_get_instances('app_mintl_process_step', $filter, $light, $order, $fields, $limitfrom, $limitnum);
    }

    /**
     * Decorate this DB object with an effective task.
     * @param ProcessTask $task;
     */
    public function set_task(ProcessTask $task) {
        $this->task = $task;
    }

    /**
     * Decorate this DB object with an effective step.
     * @param step_base $step;
     */
    public function set_step(step_base $step) {
        $this->step = $step;
        $step->set_process_step($this);
        $this->record->stepclass = get_class($step);
        $this->record->stepclass = str_replace('\\app_mintl\\step', '', $this->record->stepclass);
    }

    public function get_task() {
        if ($this->islight) {
            $this->load(null);
        }
        return $this->task;
    }

    // Process any action this step is able to process until it stops
    // for some reason (such as lack of resources, or timeout)
    // the local progress state should have been updated during the internal call.
    public function process() {
        if ($this->islight) {
            $this->load();
        }

        if ($this->timestarted == 0) {
            $this->timestarted = time();
        }

        if ($this->step instanceof step_base) {
            try {
                $this->step->process();
            } catch (MintlTemporaryException $ex) {
                // Record the reached progess.
                if ($this->step instanceof get_missings_step) {
                    $this->progress = $this->step->runprogress;
                }
            }
        }

        $this->timelastactivity = time();
        $this->save();
    }

    public function set_progress($p) {
        $this->progress = $p;
        $this->save();
    }

    public function export_for_template(renderer_base $renderer) {
        $template = new StdClass;
        $template->id = $this->id;
        $context = context_area::instance($this->get_task()->areaid);
        if (has_capability('app/mintl:managestrings', $context)) {
            if ((($this->record->progress < 100) && ($this->id == $this->get_task()->currentstepid)) ||
                   $this->step->can_replay()) {
                $params = ['what' => 'playstep', 'stepid' => $this->id, 'sesskey' => sesskey()];
                $playurl = new moogwai_url('/app/mintl/processqueue.php', $params);
                $playstr = get_string('playstep', 'app_mintl');
                // $playicon = $renderer->pix_icon('t/play', $playstr, 'core');
                $playicon = html_writer::tag('i', '', ['class' => 'fa fa-play', 'alt' => $playstr]);
                $link = html_writer::link($playurl, $playicon);
                $template->playlink = $link;
            }
            if ((($this->record->progress < 100) && ($this->id == $this->get_task()->currentstepid)) &&
                   $this->step->can_be_skipped()) {
                $params = ['what' => 'skipstep', 'stepid' => $this->id, 'sesskey' => sesskey()];
                $skipurl = new moogwai_url('/app/mintl/processqueue.php', $params);
                $skipstr = get_string('skipstep', 'app_mintl');
                // $skipicon = $renderer->pix_icon('i/next', $skipstr, 'core');
                $skipicon = html_writer::tag('i', '', ['class' => 'fa fa-pause', 'alt' => $playstr]);
                $link = html_writer::link($skipurl, $skipicon);
                $template->skiplink = $link;
            }
        }
        $template->stepname = get_string($this->record->stepclass, 'app_mintl');
        $template->progress = $this->record->progress;
        $roundedprogress = round( (int) $this->record->progress / 10) * 10;
        $attrs = ['width' => 80, 'class' => 'mintl-step-progress'];
        $template->stepprogress = $renderer->image_icon('bar'.$roundedprogress, $roundedprogress.' %', 'app_mintl', $attrs);
        return $template;
    }

}