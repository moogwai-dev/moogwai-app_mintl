<?php
// This file is part of Moogwai - private project

/**
 * Plugin post install sequence
 *
 * @package   app_mintl
 */

use moogwai_backoffice\core\context\context_app;

/**
 * Post install function.
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(ExcessiveMethodLength)
 */
function xmldb_app_mintl_install() {
    global $DB, $CFG;

    $dbman = $DB->get_manager();

    // Register app in app table.
    if (!$oldrec = $DB->get_record('app', ['component' => 'app_mintl'])) {
        $rec = new StdClass();
        $rec->component = 'app_mintl';
        $DB->insert_record('app', $rec);
    }
    context_app::instance('mintl');

    /*
     * This table cannot be handled by install.xml because it is shared
     * with other plugins that may need their own flow control definition.
     */

    /*
     * maybe later.
    $flowcodes = [
    ];

    foreach ($flowcodes as $fc) {
        $DB->insert_record('flow_control', (object)$fc);
    }
    */

    // Build storage roots
    // Path for importing remote sources.
    if (!is_dir($CFG->dataroot.'/langimport')) {
        mkdir($CFG->dataroot.'/langimport', 0777);
    }

    // Path for storing packed langpacks.
    if (!is_dir($CFG->dataroot.'/langpacks')) {
        mkdir($CFG->dataroot.'/packages', 0777);
    }

    // Temp Path for storing langpacks to pack (checkout).
    if (!is_dir($CFG->dataroot.'/langcheckout')) {
        mkdir($CFG->dataroot.'/langcheckout', 0777);
    }

    $admin = get_admin();
    $now = time();

    return true;
}

/**
 * After full install function called when first pass of install
 * has setup the plugins. this will solve circular dependancies
 * of install process.
 * @SuppressWarnings(PHPMD.CyclomaticComplexity)
 * @SuppressWarnings(PHPMD.NPathComplexity)
 * @SuppressWarnings(ExcessiveMethodLength)
 */
function xmldb_app_mintl_after_install() {
    global $CFG;

    // Register zabbix indicators if installed.
    if (is_dir($CFG->dirroot.'/report/zabbix')) {
        include_once($CFG->dirroot.'/report/zabbix/xlib.php');
        report_zabbix_register_plugin('app', 'mintl');
    }
}
