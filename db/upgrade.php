<?php
// This file is part of Moogwai - private project

/**
 * app_mintl upgrade steps.
 *
 * @package   app_mintl
 */

defined('MOOGWAI_INTERNAL') || die();

function xmldb_app_mintl_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026111001) {
        // Optional JSON detail of a step progress, used to split the progress bar in segments.
        $table = new xmldb_table('app_mintl_process_step');
        $field = new xmldb_field('stats', XMLDB_TYPE_TEXT, null, null, null, null, null, 'timelastactivity');

        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026111001, 'app', 'mintl');
    }

    return true;
}
