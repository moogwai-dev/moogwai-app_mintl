<?php
// This file is part of Moogwai - private project

/**
 * General index of language management.
 *
 * @package   app_mintl
 */
define('NO_OUTPUT_BUFFERING', true);

require(dirname(dirname(dirname(__FILE__))).'/config.php');

use moogwai_backoffice\utilities\text;
use moogwai_backoffice\utilities\progress_bar;
use app_mintl\CountryFlagApi;
use moogwai_backoffice\core\context\context_app;
use app_mintl\Area;
use app_mintl\Component;
use app_mintl\ProcessQueue;
use app_mintl\ProcessStep;
use moogwai_backoffice\utilities\html_writer;
use app_mintl\backoffice\task_controller;
use app_mintl\backoffice\task_interactive_controller;

$action = optional_param('what', false, PARAM_ALPHA);

require_login();

$url = new moogwai_url('/app/mintl/processqueue.php');
$context = context_app::instance('mintl');

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');

if (!empty($action)) {
    // Actions change data : protect against CSRF and unauthorized users.
    require_sesskey();
    require_capability('app/mintl:managestrings', $context);
}

// Non interactive controller process actions with no output updates.
if (!empty($action)) {
    $controller = new task_controller();
    $controller->receive($action);
    if ($processed = $controller->process()) {
        redirect($url);
    }
}

echo $OUTPUT->header();

// Need intractive controller after header for progressbar updates.
if (!empty($action)) {
    $controller = new task_interactive_controller();
    $controller->receive($action);

    if ($action == 'playstep') {
        // Tell what is being run before the (possibly long) processing output.
        $step = ProcessStep::instance(required_param('stepid', PARAM_INT), false);
        [$position, $count] = $step->get_position();
        $titleinfo = (object) ['position' => $position, 'count' => $count, 'title' => $step->get_title()];
        echo $OUTPUT->heading(get_string('steptitle', 'app_mintl', $titleinfo));
        echo html_writer::div(
            html_writer::tag('p', $step->get_description()).
            html_writer::tag('p', get_string('steplang', 'app_mintl', $step->get_task()->get_langcode()), ['class' => 'small text-muted']),
            'mintl-step-intro alert alert-info'
        );
    }

    $controller->process();
    echo $OUTPUT->continue_button($url);
    echo $OUTPUT->footer();
    exit(0);
}

echo $OUTPUT->heading(get_string('mintlprocesses', 'app_mintl'));

$renderer = $PAGE->get_renderer('app_mintl');
echo $renderer->main_tabs();

$str = get_string_manager();

$template = new Stdclass();
$loginurl = get_login_url();
$template->notloggedin = !isloggedin();
$template->isadmin = has_capability('moogwai/site:config', get_system_context());
$template->loginbutton = $OUTPUT->single_button($loginurl, get_string('login'));

// Think using $SESSION to hide redirection.
$registerurl = new moogwai_url('/login/signup.php', ['returnurl' => '/app/mintl/index.php']);
$template->registerbutton = $OUTPUT->single_button($registerurl, get_string('signup', 'core'));
$processqueue = ProcessQueue::instance(false);
$template->processqueue = $OUTPUT->render($processqueue);

echo $OUTPUT->render_from_template('app_mintl/processpage', $template);

echo $OUTPUT->footer();
