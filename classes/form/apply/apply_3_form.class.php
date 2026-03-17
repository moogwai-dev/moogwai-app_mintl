<?php
// this file is part of Moogwai - private project

namespace app_mintl\form\apply;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform_wizard;

/**
 * Form step to collect plugin (from existing, or new plugin to import)
 */
class apply_3_form extends moogwaiform_wizard {

    public function definition() {

        $mform = $this->_form;

        $header = get_string('apply3step', 'app_mintl', 3);
        $mform->addElement('header', 'apply_header', $header);

        $mform->addElement('select', 'component', get_string('component', 'app_mintl'), $this->_customdata['componentoptions']);

        $mform->addElement('text', 'newplugin', get_string('plugintoimport', 'app_mintl'), 'size="45"');
        $mform->setType('newplugin', PARAM_TEXT);

        $this->add_action_buttons();
    }

    public function validation($data, $files = []) {
        global $DB;

        $errors = [];

        if (empty($data['component']) && empty($data['newplugin'])) {
            $errors['component'] = get_string('mustchooseanoption', 'app_mintl');
        }

        return $errors;
    }

}