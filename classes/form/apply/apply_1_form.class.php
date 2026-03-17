<?php
// this file is part of Moogwai - private project

namespace app_mintl\form\apply;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform_wizard;

class apply_1_form extends moogwaiform_wizard {

    public function definition() {

        $mform = $this->_form;

        $header = get_string('apply1step', 'app_mintl', 1);
        $mform->addElement('header', 'apply_header', $header);

        $mform->addElement('radio', 'forwhat', '', get_string('applyforarea_help', 'app_mintl'), 1);
        $mform->setType('forwhat', PARAM_INT);

        $mform->addElement('radio', 'forwhat', '', get_string('applyforcomponent_help', 'app_mintl'), 2);
        $mform->setType('forwhat', PARAM_INT);

        $this->add_action_buttons();
    }

    public function validation($data, $files = []) {
        global $DB;

        $errors = [];

        if (empty($data['forwhat'])) {
            $errors['forwhat'] = get_string('mustchooseanoption', 'app_mintl');
        }

        return $errors;
    }

}