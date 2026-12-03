<?php
// This file is part of Moogwai - private project

/**
 * Performs checkout of the strings into the translation table
 *
 * @package    app_mintl
 */

define('NO_OUTPUT_BUFFERING', true); // progress bar is used here.

use moogwai_backoffice\core\php_time_limit;
use app_mintl\customlang\utils;
use tool_customlang\output\menu;
use moogwai_backoffice\utilities\progress_bar;
use moogwai_backoffice\utilities\single_select;
use moogwai_backoffice\exceptions\MoogwaiException;
use app_mintl\context\context_area;
use app_mintl\context\context_plugin;

require(__DIR__ . '/../../../config.php');

$areaid = optional_param('areaid', 0, PARAM_INT);
$componentid = optional_param('componentid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);
$confirm = optional_param('confirm', false, PARAM_BOOL);
$next = optional_param('next', 'edit', PARAM_ALPHA);

$url = new moogwai_url('/app/mintl/customlang/index.php', ['areaid' => $areaid, 'componentid' => $componentid]);
$PAGE->set_url($url);
require_login();

$systemcontext = get_system_context();
$allowed = false;
if (has_capability('app/mintl:managestrings', $systemcontext)) {
    // system capability superseeds everything.
    $allowed = true;
}

if (!$allowed) {
    if (!empty($areaid)) {
        // If Area manager, then is allowed for all components for this area.
        $areacontext = context_area::instance($areaid);
        require_capability('app/mintl:managestrings', $areacontext);
        $allowed = true;
    }
    if (!empty($componentid)) {
        // If Component manager, then is allowed for all areas for this component.
        $componentcontext = context_plugin::instance($componentid);
        require_capability('app/mintl:managestrings', $componentcontext);
        $allowed = true;
    }
}

$langs = utils::get_available_languages();

// pre-output actions
if ($action === 'checkout') {
    require_sesskey();
    require_capability('app/mintl:managestrings', $systemcontext);
    if (empty($lng)) {
        throw new MoogwaiException('missingparameter');
    }

    $PAGE->set_cacheable(false);    // progress bar is used here
    $output = $PAGE->get_renderer('app_mintl', 'customlang');
    echo $output->header();
    echo $output->heading(get_string('pluginname', 'app_mintl'));
    $progressbar = new progress_bar();
    $progressbar->create();         // prints the HTML code of the progress bar

    // we may need a bit of extra execution time and memory here
    php_time_limit::raise(HOURSECS);
    raise_memory_limit(MEMORY_EXTRA);
    utils::checkout($lng, $progressbar);

    echo $output->continue_button(new moogwai_url("/app/mintl/customlang/{$next}.php", ['lng' => $lng]), 'get');
    echo $output->footer();
    exit;
}

if ($action === 'checkin') {
    require_sesskey();
    require_capability('app/mintl:managestrings', $context);
    if (empty($lng)) {
        throw new MoogwaiException('missingparameter');
    }

    if (!$confirm) {
        $output = $PAGE->get_renderer('app_mintl', 'customlang');
        echo $output->header();
        echo $output->heading(get_string('pluginname', 'app_mintl'));
        echo $output->heading($langs[$area->lang], 3);
        $numofmodified = utils::get_count_of_modified();
        $params2 = [
            'areaid' => $areaid,
            'componentid' => $componentid,
        ];
        if ($numofmodified != 0) {
            echo $output->heading(get_string('modifiednum', 'app_mintl', $numofmodified), 3);
            $params = [
                'action' => 'checkin',
                'areaid' => $areaid,
                'componentid' => $componentid,
                'confirm' => 1,
            ];
            echo $output->confirm(get_string('confirmcheckin', 'app_mintl'),
                                  new moogwai_url($PAGE->url, $params),
                                  new moogwai_url($PAGE->url, $params2));
        } else {
            echo $output->heading(get_string('modifiedno', 'app_mintl', $numofmodified), 3);
            echo $output->continue_button(new moogwai_url($PAGE->url, $params2));
        }
        echo $output->footer();
        die();

    } else {
        utils::checkin();
        redirect($PAGE->url);
    }
}

$output = $PAGE->get_renderer('app_mintl', 'customlang');

// output starts here
echo $output->header();
echo $output->heading(get_string('pluginname', 'app_mintl'));

if (empty($areaid)) {
    $s = new single_select($PAGE->url, 'areaid', $areas);
    $s->label = get_accesshide(get_string('language'));
    $s->class = 'langselector';
    echo $output->box($OUTPUT->render($s), 'langselectorbox');
    echo $OUTPUT->footer();
    exit;
}

echo $output->heading($langs[$areaid], 3);

$numofmodified = utils::get_count_of_modified();

if ($numofmodified != 0) {
    echo $output->heading(get_string('modifiednum', 'app_mintl', $numofmodified), 3);
}

$menu = [];
if (has_capability('app/mintl:managestrings', $context)) {
    $params1 = [
        'action' => 'checkout',
        'areaid' => $areaid,
        'componentid' => $componentid,
    ];
    $menu['checkout'] = [
        'title'     => get_string('checkout', 'app_mintl'),
        'url'       => new moogwai_url($PAGE->url, $params1),
        'method'    => 'post',
    ];
    $params2 = [
        'action' => 'checkin',
        'areaid' => $areaid,
        'componentid' => $componentid,
    ];
    if ($numofmodified != 0) {
        $menu['checkin'] = [
            'title'     => get_string('checkin', 'app_mintl'),
            'url'       => new moogwai_url($PAGE->url, $params2),
            'method'    => 'post',
        ];
    }
    $params3 = [
        'action' => 'checkout',
        'areaid' => $areaid,
        'componentid' => $componentid,
        'next' => 'import',
    ];
    $menu['import'] = [
        'title'     => get_string('import', 'app_mintl'),
        'url'       => new moogwai_url($PAGE->url, $params3),
        'method'    => 'post',
    ];
}

if (has_capability('app/mintl:export', $context)) {
    $langdir = utils::get_localpack_location($lng);
    if (check_dir_exists(dirname($langdir)) && count(glob("$langdir/*"))) {
        $params2 = ['areaid' => $areaid, 'componentid' => $componentid];
        $menu['export'] = [
            'title'     => get_string('export', 'app_mintl'),
            'url'       => new moogwai_url("/admin/tool/customlang/export.php", $params2),
            'method'    => 'post',
        ];
    }
}
echo $output->render(new menu($menu));

echo $output->footer();
