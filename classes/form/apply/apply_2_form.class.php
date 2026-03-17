<?php
// this file is part of Moogwai - private project

namespace app_mintl\form\apply;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform_wizard;

/**
 * Form step to collect Area of application
 */
class apply_2_form extends moogwaiform_wizard {

    public function definition() {

        $mform = $this->_form;

        $header = get_string('apply2step', 'app_mintl', 2);
        $mform->addElement('header', 'apply_header', $header);

        $mform->addElement('select', 'areaid', get_string('area', 'app_mintl'), $this->_customdata['areaoptions']);

        $this->add_action_buttons();
    }

    public function validation($data, $files = []) {
        global $DB;

        $errors = [];

        if (empty($data['areaid'])) {
            $errors['areaid'] = get_string('mustchooseanoption', 'app_mintl');
        }

        return $errors;
    }

}