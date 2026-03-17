<?php
// This file is part of Moogwai - private project

namespace app_mintl\form;

use app_mintl\Area;
use app_mintl\ProcessTask;
use moogwai_backoffice\core\form\moogwaiform;

/**
 * A form to apply for being contributor
 *
 */
class apply_form extends moogwaiform {

    public function definition() {

        $mform =& $this->_form;

        $select = Area::get_processable_areas();
        $mform->addElement('select', 'langcode', get_string('lang', 'app_mintl'), $select);

        // @TODO : all templates may not be available depending on Area, f.e.
        // An unitilized area should only allow 'langinit' task model.
        $select = ProcessTask::get_task_templates();
        $mform->addElement('select', 'taskmodel', get_string('taskmodel', 'app_mintl'), $select);

        $this->add_action_buttons(true, get_string('queuetask', 'app_mintl'));
    }

}