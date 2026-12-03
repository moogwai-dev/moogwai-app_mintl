<?php
// This file is part of Moogwai - private project

/**
 * Schedules a task to process or init an area.
 * @TODO : add $areaid parameter input and speciaize to 
 * particular area. (for area translators).
 *
 * @package   app_mintl
 */
define('NO_OUTPUT_BUFFERING', true);

require(dirname(dirname(dirname(__FILE__))).'/config.php');

use app_mintl\form\task_form;
use moogwai_backoffice\core\context\context_app;
use app_mintl\backoffice\task_controller;

$url = new moogwai_url('/app/mintl/scheduletask.php');

$appcontext = context_app::instance('mintl');
$PAGE->set_url($url);
$PAGE->set_context($appcontext);

require_login();
require_capability('app/mintl:processarea', $appcontext);

$form = new task_form($url);

$returnurl = new moogwai_url('/app/mintl/processqueue.php');

if ($form->is_cancelled()) {
    redirect($returnurl);
}

if ($formdata = $form->get_data()) {
    $controller = new task_controller();
    $controller->receive('add', $formdata);
    $result = $controller->process();
    // The controller returns a message string on refusal, true on success.
    if (is_string($result)) {
        redirect($returnurl, $result);
    }
    redirect($returnurl);
}

echo $OUTPUT->header();

$form->display();

echo $OUTPUT->footer();
