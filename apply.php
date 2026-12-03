<?php
// This file is part of Moogwai - private project

/**
 * Applies to become contributor.
 * May be logged in or not (and ask for signup).
 *
 * @package   app_mintl
 */
define('NO_OUTPUT_BUFFERING', true);

require(dirname(dirname(dirname(__FILE__))).'/config.php');

use app_mintl\form\apply\apply_1_form;
use app_mintl\form\apply\apply_2_form;
use app_mintl\form\apply\apply_3_form;
use app_mintl\form\apply\apply_4_form;
use app_mintl\form\apply\apply_5_form;
use moogwai_backoffice\form\wizard;
use moogwai_backoffice\email\email_notification;
use moogwai_backoffice\controller_wizard;
use app_mintl\Area;
use app_mintl\Component;

$signup = optional_param('signup', false, PARAM_BOOL);
$step = optional_param('step', 1, PARAM_INT);

$urlparams = [
    'step' => optional_param('step', 1, PARAM_INT),
    'signup' => $signup,
];


$url = new moogwai_url('/app/mintl/apply.php', $urlparams);
$context = get_system_context();

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_heading(get_string('contributors', 'app_mintl'));

$wizard = new wizard($step);

// Choose what kind of appliance.
$wizard->add_form(new apply_1_form('app_mintl_apply', 1, false, $url, []));

// Choose on what area we apply.
$areas = Area::get_instances_menu([], 'lang');
$wizard->add_form(new apply_2_form('app_mintl_apply', 2, false, $url, ['areaoptions' => $areas]));

// Choose on what component we apply.
$wizard->add_form(new apply_3_form('app_mintl_apply', 3, false, $url, ['componentoptions' => $components]));

// Give user data for making a (manual) account.
$wizard->add_form(new apply_4_form('app_mintl_apply', 4, false, $url, []));

// Confirm appliance.
$wizard->add_form(new apply_5_form('app_mintl_apply', 5, true, $url, []));

// Make wizard routes.
if (!isloggedin() || isguestuser()) {
    $wizard->add_route(1, 2, 'forwhat', '1', false);
    $wizard->add_route(1, 3, 'forwhat', '2', false);
    $wizard->add_route(2, 4, '*', '*');
    $wizard->add_route(3, 4, '*', '*');
    $wizard->add_route(4, 5, '*', '*');
} else {
    $wizard->add_route(1, 2, 'forwhat', '1', false);
    $wizard->add_route(1, 3, 'forwhat', '2', false);
    $wizard->add_route(2, 5, '*', '*');
    $wizard->add_route(3, 5, '*', '*');
}

if ($wizard->is_cancelled()) {
    redirect(new moogwai_url('/app/moodleload/'.$urlparams['from'].'.php'));
}

if ($data = $wizard->get_data()) {

    if ($wizard->is_last()) {
        // Process the whole data.
        $alldata = $wizard->get_all_data();

        // If a user info is given, insert into incoming stack for
        // validation and send notification to admins.

        // Store into appliance table.
        $applyrecord = new StdClass();
        // Use signup when asking for a nex account. "Apply if already logged in.
        $applyrecord->type = (!empty($data->signup)) ? 'signup' : 'apply';
        $applyrecord->data = json_encode($data);
        $applyrecord->timecreated = time();
        $applyrecord->timeapproved = 0;
        $applyrecord->timerejected = 0;

        $DB->insert_record('app_mintl_apply_request', $applyrecord);

        $subject = get_string('mintlapplied_subject', 'app_mintl', $alldata);
        $notification = get_string('mintlapplied_body', 'app_mintl', $alldata);
        $mailnotification = new email_notification($alldata->email, $subject, $notification);
        $mailnotification->send();

        echo $OUTPUT->header();

        echo $OUTPUT->box_start();
        echo get_string('contributorsignupreceived', 'app_mintl');
        echo $OUTPUT->box_end();

        echo $OUTPUT->footer();
        die;
    } else {
        // Let the forms accumulate and call controller for step navigation.
        $controller = new controller_wizard($wizard);
        $controller->receive('', $data, $wizard->get_form()); // Not explicit MVC comment. Deduced from submits.
        $returnurl = $controller->process();
        if ($returnurl) {
            redirect($returnurl);
        }
    }
}

if ($step == 5) {
    // initialize a captchacode in session.
    simplecaptcha_generate($CFG->captchatype ?? 'glyphs');
}
echo $OUTPUT->header();

echo $OUTPUT->box_start();
if (isloggedin() || isguestuser()) {
    echo get_string('contributorsignupwelcome', 'app_mintl');
} else {
    echo get_string('contributorapplywelcome', 'app_mintl');
}
echo $OUTPUT->box_end();

$wizard->display();

echo $OUTPUT->footer();
