<?php
// this file is part of Moogwai - private project

namespace app_mintl\form\apply;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform_wizard;

/**
 * Form step to collect Area of application
 */
class apply_5_form extends moogwaiform_wizard {

    public function definition() {

        $mform = $this->_form;

        $header = get_string('apply5step', 'app_mintl', 5);
        $mform->addElement('header', 'apply_header', $header);

        $mform->addElement('checkbox', 'acceptance', get_string('acceptance_text', 'app_mintl'));

        $this->captchaElement = $mform->addElement('simplecaptcha', 'captcha');

        $this->add_action_buttons();
    }

    public function validation($data, $files = []) {
        global $DB;

        $errors = [];

        // Should directly set the eror message in element.
        $return = $this->captchaElement->verify($data['captcha']);

        if ($return !== true) {
            $errors['captcha'] = get_string($return);
        }

        return $errors;
    }

}