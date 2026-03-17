<?php
// This file is part of Moogwai - private project

namespace app_mintl\processor;

use app_mintl\steps\step_base;

/**
 * defines a base class for language processing in Mintl
 */
abstract class processor_base {

    /**  @var the processqueue we are processing for */
    protected $processqueue;

    /**
     * @param string $langcode 2-letter lang code
     * @param string $sourcebasepath. If not null, must exist and be a dir.
     */
    public function __construct($processqueue) {
        $this->processqueue = $processqueue;
    }

    /**
     * perform operations to setup processing before steps
     */
    public function pre_process() {
    }

    public function process() {
        foreach ($processqueue) {
        }
    }

    /**
     * perform operations to setup processing after steps
     */
    public function post_process() {
    }

    /**
     * perform operations to setup processing after ste
     * such as temps cleanups;
     */
    public function post_process() {
        delete_temp_directory($this->langpacktempdir);
    }
}