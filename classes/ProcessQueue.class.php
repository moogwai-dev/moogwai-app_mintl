<?php
// This file is part of Moogwai - private project

namespace app_mintl;

use stdClass;
use moogwai_url;
use moogwai_backoffice\exceptions\MoogwaiException;
use moogwai_backoffice\core\component as core_component;
use moogwai_backoffice\utilities\progress_bar;
use moogwai_backoffice\core\output\renderable;
use moogwai_backoffice\core\output\templatable;
use moogwai_backoffice\core\output\renderer_base;
use moogwai_backoffice\core\context\context_app;

/**
 * An general queue that holds running langpack processes.
 * A process queue manages langpack processing tasks. Langpack tasks
 * are backuped in database, because they may enter in stale state
 * when resources are missing, or someone is being editing a langpack.
 *
 * Queue will schedule area processings depending on the configured strategy
 * (random, lessready, nearready)
 * ProcessQueu only resides in memory when processed, or when displayed.
 */
class ProcessQueue implements renderable, templatable {

    /** @var max processes in stack */
    public const MAXPROCESSES = 4;

    /** @var the task stack */
    protected $tasks = [];

    /**  @var the base path where checkouts reside */
    protected $langpackcheckoutbase;

    /**  @var the base path where finalized langpacks are stored for delivery */
    protected $langpackstoragebase;

    /**  @var the base path where remote packs are imported */
    protected $langpacksourcebase;

    /** */
    protected $islight;

    /**
     * Initiates the queue, loading task states
     */
    protected function __construct($light = false) {
        global $CFG;

        $this->islight = true;
        $this->langpackcheckoutbase = $CFG->dataroot.'/langcheckout';
        $this->langpackstoragebase = $CFG->dataroot.'/langpacks';
        $this->langpacksourcebase = $CFG->dataroot.'/langimport';

        if (!is_dir($this->langpackcheckoutbase)) {
            mkdir($this->langpackcheckoutbase, 0777);
        }
        if (!is_dir($this->langpackstoragebase)) {
            mkdir($this->langpackstoragebase, 0777);
        }
        if (!is_dir($this->langpacksourcebase)) {
            mkdir($this->langpacksourcebase, 0777);
        }

        if (!$light) {
            $this->load();
        }
    }

    /**
     * Singleton implementation.
     */
    public static function instance($light = false) {
        static $PQ;

        if (is_null($PQ)) {
            $PQ = new ProcessQueue($light);
        }

        if (!$light) {
            if ($PQ->islight) {
                $PQ->load();
            }
        }

        return $PQ;
    }

    /**
     * Populate
     */
    protected function load() {
        global $DB;

        $this->tasks = ProcessTask::get_instances([], false, 'id', '*', 0, '', $this);
        foreach ($this->tasks as $task) {
            $task->set_queue($this);
        }

        $this->islight = false;
    }

    public function get_source_base() {
        return $this->langpacksourcebase;
    }

    public function get_storage_base() {
        return $this->langpackstoragebase;
    }

    public function get_checkout_base() {
        return $this->langpackcheckoutbase;
    }

    /**
     * Commit all task state changes.
     */
    public function commit() {
        foreach ($tasks as $task) {
            $task->commit();
        }
    }

    /**
     * @param renderer_base $renderer
     */
    public function export_for_template(renderer_base $renderer) {

        $template = new StdClass();
        if (!empty($this->tasks)) {
            foreach ($this->tasks as $task) {
                $template->tasks[] = $task->export_for_template($renderer);
            }
        } else {
            $template->notaskscheduled = $renderer->notification(get_string('notasks', 'app_mintl'));
        }

        $appcontext = context_app::instance('mintl');
        if (self::count_tasks() < self::MAXPROCESSES) {
            if (has_capability('app/mintl:processarea', $appcontext)) {
                $addtaskurl = new moogwai_url('/app/mintl/scheduletask.php');
                $template->addtaskbutton = $renderer->single_button($addtaskurl, get_string('addtask', 'app_mintl'));
            }
        }

        return $template;
    }

    /**
     * Counts the tasks that still hold a place in the queue. Completed tasks are kept
     * for display but do not hold a place; failed, paused or stale tasks do, until deleted.
     * @return int
     */
    public static function count_tasks() {
        global $DB;

        return $DB->count_records_select('app_mintl_process_task', ' state <> ? ', ['complete']);
    }
}
