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
use app_mintl\backoffice\task_controller;
use app_mintl\backoffice\task_interactive_controller;

$action = optional_param('what', false, PARAM_ALPHA);

$url = new moogwai_url('/app/mintl/index.php');
$context = context_app::instance('mintl');

require_login();
require_capability('app/mintl:managestrings', $context);

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');


echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('contributors', 'app_mintl'));

$renderer = $PAGE->get_renderer('app_mintl');
echo $renderer->main_tabs();

$str = get_string_manager();

$template = new Stdclass();
$loginurl = get_login_url();
$template->notloggedin = !isloggedin();
$template->isadmin = has_capability('moogwai/site:config', get_system_context());
$template->loginbutton = $OUTPUT->single_button($loginurl, get_string('login'));

// Think using $SESSION to hide redirection.

echo $OUTPUT->render_from_template('app_mintl/contribspage', $template);

echo $OUTPUT->footer();
