<?php
// This file is part of Moogwai - private project

/**
 * Base class for all processing steps.
 *
 * @package    app_mintl
 */

namespace app_mintl\steps;

use app_mintl\ProcessTask;
use app_mintl\ProcessStep;

abstract class step_base {

    /** @var the step's caller. */
    protected ProcessTask $task;

    /** @var The calling process step. */
    protected ProcessStep $processstep;

    /** @var A progress bar. */
    protected $progressbar;

    public function __construct(ProcessTask $task) {
        $this->task = $task;
    }

    public function set_process_step(ProcessStep $step) {
        $this->processstep = $step;
    }

    public function get_process_step(): ?ProcessStep {
        return $this->processstep;
    }

    public abstract function process();

    /**
     * If this step may have a significantly long time for processing
     * then tell we have progressbar
     */
    public function has_progressbar() {
        return false;
    }

    public function get_progressbar() {
        return null;
    }

    public function update_progress() {
    }

    public function can_be_skipped() {
        return false;
    }

    public function can_replay() {
        return false;
    }
}