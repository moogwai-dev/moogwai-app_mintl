<?php
// This file is part of Moogwai - private project

namespace app_mintl\customlang;

defined('MOOGWAI_INTERNAL') || die();

use Exception;
use StdClass;
use moogwai_backoffice\exceptions\CodingException;
use moogwai_backoffice\core\component as core_component;
use moogwai_backoffice\utilities\progress_bar;
use app_mintl\Area;
use app_mintl\Component;

/**
 * Provides various utilities to be used by the plugin
 *
 * All the public methods here are static ones, this class can not be instantiated
 */
class utils {

    /**
     * Rough number of strings that are being processed during a full checkout.
     * This is used to estimate the progress of the checkout.
     */
    const ROUGH_NUMBER_OF_STRINGS = 32000;

    /** @var array cache of {@link self::list_components()} results */
    private static $components = null;

    /**
     * This class can not be instantiated
     */
    private function __construct() {
    }

    public static function get_available_languages() {

        $langs = get_string_manager()->get_list_of_translations();

        foreach ($langs as $l => $lang) {
            $area = Area::instance_by_lang($l);
            if (!has_capability('app/mintl:managestrings', $area->get_context())) {
                unset($langs[$l]);
            }
        }

        return $langs;
    }

    /**
     * Returns a list of all components installed on the server
     *
     * @return array (string)legacyname => (string)frankenstylename
     */
    public static function list_components() {

        if (self::$components === null) {
            $list['moogwai'] = 'core';

            $coresubsystems = core_component::get_core_subsystems();
            ksort($coresubsystems); // Should be but just in case.
            foreach ($coresubsystems as $name => $location) {
                if (core_component::is_packed_subsystem($name)) {
                    $list[$name] = 'moogwai_' . $name;
                } else {
                    $list[$name] = 'core_' . $name;
                }
            }

            $plugintypes = core_component::get_plugin_types();
            foreach ($plugintypes as $type => $location) {
                $pluginlist = core_component::get_plugin_list($type);
                foreach ($pluginlist as $name => $ununsed) {
                    $list[$type . '_' . $name] = $type . '_' . $name;
                }
            }
            self::$components = $list;
        }
        return self::$components;
    }

    /**
     * Updates the translator database with the strings from the lang package DB.
     *
     * this loads :
     * - The english set as reference from app_mintl_component_string, updated from plugins if discovered
     * in this moogwai instance.
     * - The origin set as the content of app_mintl_component_string, updated from plugins if discovered
     * in this moogwai instance and plugin has a hardcoded language pack.
     * - The local set as the content of app_mintl_component_string_custom for the current
     * contributor.
     *
     * This should be executed each time before going to the translation page
     *
     * @param string $lang language code to checkout
     * @param array $usercomponents plugins to checkout, if null, checkouts all components.
     * component frankenstyle keyed by id.
     * @param progress_bar $progressbar optionally, the given progress bar can be updated
     */
    public static function checkout($lang, $usercomponents, progress_bar $progressbar = null) {
        global $DB, $CFG;

        // For behat executions we are going to load only a few components in the
        // language customisation structures. Using the whole "en" langpack is
        // too much slow (leads to Selenium 30s timeouts, especially on slow
        // environments) and we don't really need the whole thing for tests. So,
        // apart from escaping from the timeouts, we are also saving some good minutes
        // in tests.
        $behatneeded = ['core', 'core_langconfig', 'tool_customlang'];

        // make sure that all components are registered.
        Component::initialize_components();
        Component::initialize_stringrefs();

        // initialize the progress counter - stores the number of processed strings
        $done = 0;
        $componentprogress = get_string('checkoutinprogress', 'app_mintl');

        $stringman  = get_string_manager();
        if (is_array($usercomponents)) {
            list($insql, $inparams) = $DB->get_in_or_equal(array_keys($usercomponents));
            $select = ' id '.$insql;
            $components = $DB->get_records_select('app_mintl_component', $select, $inparams);
        } else {
            $components = $DB->get_records('app_mintl_component');
        }

        $totalcomptoload = count($components);

        $i = 0;
        foreach ($components as $cpid => $component) {

            $english = $DB->get_records('app_mintl_ref_string', ['componentid' => $cpid]);

            $sql = "
                SELECT
                    s.*
                FROM
                    {app_mintl_component_string} s
                WHERE
                    lang = ? AND
                    componentid = ?
                ORDER BY
                    stringid
            ";
            $master = $DB->get_records($sql, [$lang, $component->id]);

            // Empty the temporary custom records.
            $DB->delete_records('app_mintl_component_custom', ['userid' => $USER->id]);

            // Refill user's temp working place.
            foreach ($master as $ms) {
                $ms->userid = $USER->id;
                $ms->timemodified = 0; // Reset timemodified to check modified strings.
                $DB->insert_record('app_mintl_component_custom', $ms);
            }

            $i++;
            if (!is_null($progressbar)) {
                $done++;
                $donepercent = floor($i / $totalcomptoload * 100);
                $progressbar->update_full($donepercent, $componentprogress);
            }
        }

        if (!is_null($progressbar)) {
            $progressbar->update_full(100, get_string('checkoutdone', 'app_mintl'));
        }
    }

    /**
     * Exports the translator database into the official stringstore.
     *
     * @param mixed $lang language code
     */
    public static function checkin($lang) {
        global $DB, $USER, $CFG;

        if ($lang !== clean_param($lang, PARAM_LANG)) {
            return false;
        }

        // Get all customized (by current user) strings from updated valid components.
        $sql = "
            SELECT
                s.*
            FROM
                {app_mintl_component_custom} s
            JOIN
                {app_mintl_component} c
            ON
                s.componentid = c.id
            WHERE
                s.lang = ? AND
                s.source = ? AND
                s.validated = 1 AND
                s.userid = ?
            ORDER BY
                stringid
        ";
        $strings = $DB->get_records_sql($sql, [$lang, $USER->id, $USER->id]);

        $transaction = $DB->start_delegated_transaction();

        foreach ($strings as $s) {
            $params = ['componentid' => $s->componentid, 'stringid' => $s->stringid];
            $oldstringid = $DB->get_field('app_mintl_component_string', 'id', $params);
            $s->id = $oldstringid;
            unset($s->userid);
            if ($s->timemodified == 0) {
                unset($s->timemodified); // Keep original value.
            }
            $DB->update_record('app_mintl_component_string', $s);
        }

        $transaction->$DB->allow_commit();
    }

    /**
     * Returns full path to the directory where local packs are dumped into
     *
     * @param string $lang language code
     * @return string full path
     */
    public static function get_localpack_location($lang) {
        global $CFG;

        return $CFG->langlocalroot.'/'.$lang.'_local';
    }

    /**
     * Writes strings into a local language pack file
     *
     * @param string $component the name of the component
     * @param array $strings
     * @return void
     */
    protected static function dump_strings($lang, $component, $strings) {
        global $CFG;

        if ($lang !== clean_param($lang, PARAM_LANG)) {
            debugging('Unable to dump local strings for non-installed language pack .'.s($lang));
            return false;
        }
        if ($component !== clean_param($component, PARAM_COMPONENT)) {
            throw new CodingException('Incorrect component name');
        }
        if (!$filename = self::get_component_filename($component)) {
            debugging('Unable to find the filename for the component '.s($component));
            return false;
        }
        if ($filename !== clean_param($filename, PARAM_FILE)) {
            throw new CodingException('Incorrect file name '.s($filename));
        }
        list($package, $subpackage) = component::normalize_component($component);
        $packageinfo = " * @package    $package";
        if (!is_null($subpackage)) {
            $packageinfo .= "\n * @subpackage $subpackage";
        }
        $filepath = self::get_localpack_location($lang);
        $filepath = $filepath.'/'.$filename;
        if (!is_dir(dirname($filepath))) {
            check_dir_exists(dirname($filepath));
        }

        if (!$f = fopen($filepath, 'w')) {
            debugging('Unable to write '.s($filepath));
            return false;
        }
        fwrite($f, <<<EOF
<?php

// This file is part of Moogwai - private project

/**
 * Local language pack from $CFG->wwwroot
 *
$packageinfo
 */

defined('MOOGWAI_INTERNAL') || die();


EOF
        );

        foreach ($strings as $stringid => $text) {
            if ($stringid !== clean_param($stringid, PARAM_STRINGID)) {
                debugging('Invalid string identifier '.s($stringid));
                continue;
            }
            fwrite($f, '$string[\'' . $stringid . '\'] = ');
            fwrite($f, var_export($text, true));
            fwrite($f, ";\n");
        }
        fclose($f);
        @chmod($filepath, $CFG->filepermissions);
    }

    /**
     * Returns the name of the file where the component's local strings should be exported into
     *
     * @param string $component normalized name of the component, eg 'core' or 'mod_workshop'
     * @return string|boolean filename eg 'moogwai.php' or 'workshop.php', false if not found
     */
    protected static function get_component_filename($component) {

        $return = false;
        foreach (self::list_components() as $legacy => $normalized) {
            if ($component === $normalized) {
                $return = $legacy.'.php';
                break;
            }
        }
        return $return;
    }

    /**
     * Returns the number of modified strings checked out in the translator
     * in the current workspace of the user.
     *
     * @param string $lang language code
     * @return int
     */
    public static function get_count_of_modified() {
        global $DB, $USER;

        $select = ' userid = :userid AND timemodified > 0 ';
        $params = ['userid' => $USER->id];
        return $DB->count_records_select('app_mintl_component_custom', $select, $params);
    }

    /**
     * Saves filter data into a persistant storage such as user session
     *
     * @see self::load_filter()
     * @param stdclass $data filter values
     * @param stdclass $persistant storage object
     */
    public static function save_filter(stdclass $data, stdclass $persistant) {
        if (!isset($persistant->tool_customlang_filter)) {
            $persistant->tool_customlang_filter = array();
        }
        foreach ($data as $key => $value) {
            if ($key !== 'submit') {
                $persistant->tool_customlang_filter[$key] = serialize($value);
            }
        }
    }

    /**
     * Loads the previously saved filter settings from a persistent storage
     *
     * @see self::save_filter()
     * @param stdclass $persistant storage object
     * @return stdclass filter data
     */
    public static function load_filter(stdclass $persistant) {
        $data = new stdclass();
        if (isset($persistant->tool_customlang_filter)) {
            foreach ($persistant->tool_customlang_filter as $key => $value) {
                $data->{$key} = unserialize($value);
            }
        }
        return $data;
    }
}
