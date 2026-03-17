<?php
// this file is part of Moogwai - private project

namespace app_mintl\form\apply;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\form\moogwaiform_wizard;
use moogwai_backoffice\core\user;
use moogwai_backoffice\core\date;

/**
 * Form step to collect user data for adding an account
 */
class apply_4_form extends moogwaiform_wizard {

    protected $captchaElement;

    public function definition() {
        global $CFG;

        $mform = $this->_form;
        $strrequired = get_string('required');

        $header = get_string('apply4step', 'app_mintl', 4);
        $mform->addElement('header', 'apply_header', $header);

        $mform->addElement('text', 'email', get_string('email'), 'maxlength="100" size="30"');
        $mform->addRule('email', $strrequired, 'required', null, 'client');
        $mform->setType('email', PARAM_RAW_TRIMMED);

        $choices = [];
        $choices['0'] = get_string('emaildisplayno', 'core');
        $choices['1'] = get_string('emaildisplayyes', 'core');
        $choices['2'] = get_string('emaildisplaypowerusers', 'moogwai_user');
        $mform->addElement('select', 'maildisplay', get_string('emaildisplay', 'core'), $choices);
        $mform->setDefault('maildisplay', user::get_property_default('maildisplay'));
        $mform->addHelpButton('maildisplay', 'emaildisplay');

        $mform->addElement('text', 'firstname', get_string('firstname'), 'size="45"');
        $mform->addRule('firstname', $strrequired, 'required', null, 'client');
        $mform->setType('firstname', PARAM_TEXT);

        $mform->addElement('text', 'lastname', get_string('firstname'), 'size="45"');
        $mform->addRule('lastname', $strrequired, 'required', null, 'client');
        $mform->setType('lastname', PARAM_TEXT);

        $mform->addElement('text', 'city', get_string('city'), 'maxlength="120" size="21"');
        $mform->setType('city', PARAM_TEXT);
        if (!empty($CFG->defaultcity)) {
            $mform->setDefault('city', $CFG->defaultcity);
        }

        $choices = get_string_manager()->get_list_of_countries();
        $choices = ['' => get_string('selectacountry') . '...'] + $choices;
        $mform->addElement('select', 'country', get_string('selectacountry'), $choices, $purpose);
        $mform->addRule('country', $strrequired, 'required', null, 'client');
        if (!empty($CFG->country)) {
            $mform->setDefault('country', user::get_property_default('country'));
        }

        if (isset($CFG->forcetimezone) && $CFG->forcetimezone != 99) {
            $choices = date::get_list_of_timezones($CFG->forcetimezone);
            $mform->addElement('statictext', 'forcedtimezone', get_string('timezone'), $choices[$CFG->forcetimezone]);
            $mform->addElement('hidden', 'timezone');
            $mform->setType('timezone', user::get_property_type('timezone'));
        } else {
            $choices = date::get_list_of_timezones($user->timezone, true);
            $mform->addElement('select', 'timezone', get_string('timezone'), $choices);
            $mform->setDefault('timezone', $CFG->timezone ?? 'Europe/London');
        }

        $translations = get_string_manager()->get_list_of_translations();
        $mform->addElement('select', 'lang', get_string('preferredlanguage'), $translations);
        $mform->addRule('lang', $strrequired, 'required', null, 'client');
        $lang = empty($user->lang) ? $CFG->lang : $user->lang;
        $mform->setDefault('lang', $lang);

        $mform->addElement('text', 'institution', get_string('institution'), 'size="45"');
        $mform->setType('institution', PARAM_TEXT);

        $mform->addElement('text', 'department', get_string('department'), 'size="45"');
        $mform->setType('department', PARAM_TEXT);

        $plhdr = get_string('motivation_help', 'app_mintl');
        $attributes = 'wrap="virtual" rows="10" cols="50" placeholder="'.$plhdr.'"';
        $mform->addElement('textarea', 'motivation', get_string('motivation', 'app_mintl'), $attributes);
        $mform->addRule('motivation', $strrequired, 'required', null, 'client');
        $mform->setType('motivation', PARAM_TEXT);

        $this->add_action_buttons();
    }

    public function validation($data, $files = []) {
        global $DB;

        $errors = [];

        if ($DB->get_record('user', ['email' => $data['email']])) {
            $errors['email'] = get_string('emailalreadyinuse', 'app_mintl');
        }

        return $errors;
    }

}