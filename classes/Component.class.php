<?php
// This file is part of Moogwai - private project

namespace app_mintl;

use stdClass;
use DirectoryIterator;
use moogwai_backoffice\exceptions\MoogwaiException;
use moogwai_backoffice\core\component as core_component;
use moogwai_backoffice\utilities\progress_bar;

/**
 * A Component has language strings to manage in all supported languages.
 */
class Component extends DBObject {

    static $COMPONENTS = []; // internal memory cache.

    protected function __construct($idorrecord, $light = false) {
        parent::__construct($idorrecord, $light);
    }

    /**
     * Instanciation.
     */
    public static function instance($component, $filename) {
        global $DB;

        $key = $component.'|'.$filename;

        if (!array_key_exists($key, self::$COMPONENTS)) {
            self::$COMPONENTS[$key] = new Component($id);
        }

        return self::$COMPONENTS[$key];
    }

    /**
     * This loads reference strings key set from local component,
     * updating components.
     */
    public static function initialize_components() {
        global $DB, $CFG;

        // initialize packed subsystems.
        // Packed subsystems will have strings packaged inside.
        // Other subsystems have strings in core files.

        $components = core_component::get_all_versions();
        foreach ($components as $plugin => $version) {
            if ($plugin == 'core') {
                // We must find it !
                $coreversion = $version;
            }
            if (!$oldrecord = $DB->get_record('app_mintl_component', ['name' => $plugin])) {
                $rec = new StdClass();
                $rec->name = $plugin;
                $rec->version = $version;
                $rec->variant = '';
                $DB->insert_record('app_mintl_component', $rec);
            } else {
                $oldrecord->version = $version;
                $DB->update_record('app_mintl_component', $oldrecord);
            }
        }

        if (!isset($coreversion)) {
            throw new CodingException("No core version found.");
        }

        // Now add core subcomponents, from core lang files.
        $iterator = new DirectoryIterator($CFG->dirroot.'/lang/en');
        foreach($iterator as $entry) {
            if ($entry->isDot()) {
                continue;
            }
            $basename = $entry->getBasename('.php');
            if ($basename == 'core') {
                continue;
            }
            if (!$oldrecord = $DB->get_record('app_mintl_component', ['name' => 'core_'.$basename])) {
                $rec = new StdClass();
                $rec->name = 'core_'.$basename;
                $rec->version = $coreversion;
                $rec->variant = '';
                $DB->insert_record('app_mintl_component', $rec);
            } else {
                $oldrecord->version = $coreversion;
                $DB->update_record('app_mintl_component', $oldrecord);
            }
        }
    }

    /**
     * This get all reference strings from the local implementation, opening
     * all local lang files and collecting strings into the ref table.
     * the ref table may content additional, non installed component references
     * 
     */
    public static function initialize_stringrefs(progress_bar $progressbar) {
        global $DB, $CFG;

        $manager = get_string_manager();
        self::initialize_components();
        $components = $DB->get_records_menu('app_mintl_component', [], 'id', 'name,id');

        // Get all component list.
        $allcomponents = core_component::get_all_versions();

        // Add additional core subcomponents from components.
        foreach (array_keys($components) as $cp) {
            if (strpos($cp, 'core_') === 0) {
                $allcomponents[$cp] = $allcomponents['core'];
            }
        }
        ksort($allcomponents);

        $allcompnum = count($allcomponents);
        $i = 0;
        foreach ($allcomponents as $component => $unused) {
            $strings = $manager->load_component_strings($component, 'en', true, true);
            $rec = new StdClass();
            if (!array_key_exists($component, $components)) {
                throw new CodingException("Unkown component ");
            }
            $rec->componentid = $components[$component];
            if ($CFG->debug >= DEBUG_NORMAL) {
                echo "Loading ref strings for $component ($componentid) <br/>";
            }
            foreach ($strings as $stringid => $original) {
                $rec->stringid = $stringid;
                $rec->original = $original;
                $params = ['componentid' => $rec->componentid, 'stringid' => $stringid];
                if (!$oldrec = $DB->get_record('app_mintl_ref_string', $params)) {
                    $DB->insert_record('app_mintl_ref_string', $rec);
                } else {
                    $rec->id = $oldrec->id;
                    $DB->update_record('app_mintl_ref_string', $rec);
                }
            }
            $i++;
            $progressbar->update_full(round($i / $allcompnum * 100), get_string('loadingrefstrings', 'app_mintl'));
        }

        $progressbar->update_full(100, get_string('loadingrefstrings', 'app_mintl'));
    }

    /**
     * This get all reference strings from the local implementation, opening
     * all local lang files and collecting strings into the ref table.
     * the ref table may content additional, non installed component references
     * 
     */
    public static function unload_stringrefs() {
        global $DB;

        $DB->delete_records('app_mintl_ref_string');
    }
}
