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

$action = optional_param('what', false, PARAM_ALPHA);

$url = new moogwai_url('/app/mintl/index.php');
$context = context_app::instance('mintl');

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');

echo $OUTPUT->header();

echo $OUTPUT->heading(get_string('mintlwelcome', 'app_mintl'));

$str = get_string_manager();

$template = new Stdclass();
$loginurl = get_login_url();
$template->notloggedin = !isloggedin();
$template->loginbutton = $OUTPUT->single_button($loginurl, get_string('login'));
$template->languages = [];

$countryflagsapi = new CountryFlagApi();

// Base language
$lang = new StdClass();
$areaen = Area::instance_by_lang('en');
$template->langen = get_string(get_string('iso6392', 'core_langconfig', null, 'en'), 'core_iso6392');
$template->countryflagurlen = $countryflagsapi->get_cached_flag_url('en');
$template->fillratioen = '100';
$template->fillratiobaren = '';
$template->statusiconen = $areaen->get_status('icon');
$template->statusen = $areaen->get_status('name');

foreach (Area::$SUPPORTEDAREAS as $langcode) {
    $area = Area::instance_by_lang($langcode);
    $langtpl = new StdClass();
    $langtpl->langcode = text::strtoupper($langcode);
    $langtpl->lang = $str->get_lang_name($langcode);
    $langtpl->countryflagurl = $countryflagsapi->get_cached_flag_url($langcode);
    $langtpl->statusicon = $area->get_status('icon');
    $langtpl->status = $area->get_status('name');
    if ($area->status == Area::AVAILABLE) {
        $langtpl->downloadurl = 'https://download.moogwai.org/app/mintl/download.php/langpacks/'.moogwai_major_version().'/'.$langcode.'.zip';
    }
    $langtpl->ratiobar = $area->get_ratios();
    if ($area->stringscount) {
        $ratio = round(($area->sourcecount + $area->iacount + $area->contribcount) / $area->stringscount * 100);
        $langtpl->fillratio = $ratio;
        if ($ratio < 60) {
            $langtpl->fillratioclass = 'mintl-poor';
        }
        else if ($ratio < 80) {
            $langtpl->fillratioclass = 'mintl-mature';
        }
        else {
            $langtpl->fillratioclass = 'mintl-good';
        }
    } else {
        $langtpl->fillratio = '??';
    }
    $langtpl->fillratiobar = '';
    $template->languages[] = $langtpl;
}

// Think using $SESSION to hide redirection.
$registerurl = new moogwai_url('/login/signup.php', ['returnurl' => '/app/mintl/index.php']);
$template->registerbutton = $OUTPUT->single_button($registerurl, get_string('signup', 'core'));
$processqueue = ProcessQueue::instance(false);
$template->processqueue = $OUTPUT->render($processqueue);
$applyurl = new moogwai_url('/app/mintl/apply.php');
$template->isloggedin = isloggedin() || isguestuser();
$template->contributorapplybutton = $OUTPUT->single_button($applyurl, get_string('apply', 'app_mintl'));
$applyurl = new moogwai_url('/app/mintl/apply.php', ['signup' => true]);
$template->contributorsignupbutton = $OUTPUT->single_button($applyurl, get_string('signup', 'app_mintl'));

echo $OUTPUT->render_from_template('app_mintl/welcomepage', $template);

echo $OUTPUT->footer();
