<?php
// This file is part of MooGWAI - private project

/**
 * Hooks implementation.
 *
 * @package    theme_klassplace
 */
namespace app_mintl\hook\output;

class after_config {
    /**
     * Plugs in deepl autoloader.
     */
    public static function callback(\moogwai_backoffice\core\hook\output\after_config $hook): void {
        global $CFG;
        include_once($CFG->dirroot.'/app/mintl/classes/deepl/vendor/autoload.php');
    }
}