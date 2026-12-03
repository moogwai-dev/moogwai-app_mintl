<?php
// This file is part of Moogwai - private project

/**
 * @package    app_mintl
 */

require(__DIR__ . '/../../../config.php');

use moogwai_backoffice\core\context\context_system;
use tool_customlang\form\filter_form;
use app_mintl\context\context_area;
use app_mintl\context\context_plugin;
use app_mintl\customlang\utils;
use app_mintl\customlang\translator;

require_login();

$areaid = optional_param('areaid', 0, PARAM_INT);
$componentid = optional_param('componentid', 0, PARAM_INT);
$currentpage = optional_param('p', 0, PARAM_INT);
$translatorsubmitted = optional_param('translatorsubmitted', 0, PARAM_BOOL);

$url = new moogwai_url('/app/mintl/customlang/edit.php', ['areaid' => $areaid, 'componentid' => $componentid]);
$PAGE->set_url($url);

$systemcontext = get_system_context();
$context = $systemcontext;
if (has_capability('app/mintl:managestrings', $systemcontext)) {
    // system capability superseeds everything.
    $allowed = true;
}

if (!$allowed) {
    if (!empty($areaid)) {
        // If Area manager, then is allowed for all components for this area.
        $areacontext = context_area::instance($areaid);
        require_capability('app/mintl:managestrings', $areacontext);
        $context = $areacontext;
        $allowed = true;
    }
    if (!$allowed) {
        if (!empty($componentid)) {
            // If Component manager, then is allowed for all areas for this component.
            $componentcontext = context_plugin::instance($componentid);
            require_capability('app/mintl:managestrings', $componentcontext);
            $context = $componentcontext;
            $allowed = true;
        }
    }
}

$PAGE->requires->js_init_call('M.app_mintl.init_editor', [], true);
$PAGE->set_pagelayout('standard');
$PAGE->set_context($context);
$PAGE->breadcrumb->add(get_string('editlangpack', 'app_mintl'), $PAGE->url);


if (empty($lng)) {
    // PARAM_LANG validation failed
    throw new MoogwaiException('missingparameter');
}

// pre-output processing
$filter     = new filter_form($PAGE->url, null, 'post', '', array('class'=>'filterform'));
$filterdata = utils::load_filter($USER);
$filter->set_data($filterdata);

if ($filter->is_cancelled()) {
    redirect($PAGE->url);

} else if ($submitted = $filter->get_data()) {
    utils::save_filter($submitted, $USER);
    redirect(new moogwai_url($PAGE->url, ['p' => 0]));
}

if ($translatorsubmitted) {
    $strings = optional_param_array('cust', [], PARAM_RAW);
    $updates = optional_param_array('updates', [], PARAM_INT);
    $checkin = optional_param('savecheckin', false, PARAM_RAW);

    if ($checkin === false) {
        $nexturl = new moogwai_url($PAGE->url, ['p' => $currentpage]);
    } else {
        $params = ['action' => 'checkin', 'areaid' => $areaid, 'sesskey' => sesskey()];
        $nexturl = new moogwai_url('/admin/tool/customlang/index.php', $params);
    }

    if (!is_array($strings)) {
        $strings = [];
    }

    $current = $DB->get_records_list('app_mintl_component_custom', 'id', array_keys($strings));
    $now = time();

    if (!is_array($updates)) {
        $updates = [];
    }

    if (!empty($updates)) {
        list($sql, $params) = $DB->get_in_or_equal($updates);
        $DB->set_field_select('tool_customlang', 'outdated', 0, "local IS NOT NULL AND id $sql", $params);
    }

    redirect($nexturl);
}

$translator = new translator($PAGE->url, $areaid, $filterdata, $currentpage);

// Output starts here.
$output     = $PAGE->get_renderer('app_mintl', 'customlang');
$paginator  = $output->paging_bar($translator->numofrows, $currentpage, translator::PERPAGE, $PAGE->url, 'p');

echo $output->header();
$filter->display();
echo $paginator;
echo $output->render($translator);
echo $paginator;
echo $output->footer();
