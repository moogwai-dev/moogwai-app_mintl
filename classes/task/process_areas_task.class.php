<?php
// This file is part of Moogwai - Private project

/**
 * Daily notifications
 *
 * @package app_shop
 */

namespace app_mintl\task;

use Exception;
use app_mintl\exceptions\TemporaryException;
use moogwai_backoffice\core\task\scheduled_task;
use app_mintl\ProcessTask;

/**
 * Scheduled task to compile completion based checks.
 */
class process_areas_task extends scheduled_task {

    const MAX_RUN_DURATION = 500;

    /**
     * Get a descriptive name for this task (shown to admins).
     *
     * @return string
     */
    public function get_name() {
        return get_string('task_process_areas', 'app_mintl');
    }

    /**
     * Do the job.
     */
    public function execute() {
        global $CFG;

        $starttime = time();

        $running = ProcessTask::get_instances(['state' => 'running']);

        foreach ($running as $running) {
            try {
                $running->load();
                $running->run();
            } catch(MintlTemporaryException $ex) {
                // @TODO : log issues somewhere.
            } catch(Exception $ex) {
                // @TODO : log issues somewhere.
            }
            $ticktime = time();

            if ($ticktime - $starttime > self::MAX_RUN_DURATION) {
                return;
            }
        }
    }
}