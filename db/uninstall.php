<?php
// This file is part of Moogwai - private project

/**
 * Plugin uninstall sequence
 *
 * @package   app_mintl
 */

/**
 * Post install function.
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(ExcessiveMethodLength)
 */
function xmldb_app_mintl_uninstall() {
    global $DB, $CFG;

    // Unregister from app table.
    $app = $DB->get_record('app', ['component' => 'app_mintl']);
    $DB->delete_records('app', ['id' => $app->id]);
    $DB->delete_records('context', ['contextlevel' => CONTEXT_APP, 'instanceid' => $app->id]);
}
