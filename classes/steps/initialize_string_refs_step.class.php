<?php
// This file is part of Moogwai - private project


namespace app_mintl\steps;

use moogwai_backoffice\utilities\progress_bar;
use app_mintl\Component;
use app_mintl\ProcessTask;

class initialize_string_refs_step extends step_base {

    protected $progressbar;

    public function __construct(ProcessTask $task) {

        parent::__construct($task);

        static $htmlid = 0;

        $htmlid++;
        $this->progressbar = new progress_bar('app_mintl_strrefs_'.$htmlid, 500);
    }

    public function process() {
        $this->progressbar->create();
        Component::initialize_stringrefs($this->progressbar);
        $this->processstep->set_progress(100);
    }

    public function has_progressbar() {
        return true;
    }

    public function get_progressbar() {
        return $this->progressbar;
    }

    public function can_be_skipped() {
        return true;
    }

    public function can_replay() {
        return true;
    }
}