<?php
// This file is part of Moogwai - private project

namespace app_mintl\models;

/**
 * The task model base serves as base class for all other model concrete descriptions
 * A task model provides a pattern of steps that will need to be setup when a task of this model
 * is created. It serves as factory for tasks being queued.
 */
class langinit_model extends task_model_base {

    public function define_steps() {
        $this->stepdefs[] = 'initialize_string_refs_step';
        $this->stepdefs[] = 'get_source_step';
        $this->stepdefs[] = 'load_strings_from_source_step';
        $this->stepdefs[] = 'get_missings_step';
        $this->stepdefs[] = 'checkout_step';
        $this->stepdefs[] = 'build_package_step';
    }

}
