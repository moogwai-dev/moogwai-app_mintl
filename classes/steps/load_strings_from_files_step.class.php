<?php
// This file is part of Moogwai - private project

namespace app_mintl\steps;

use stdClass;
use DirectoryIterator;
use app_mintl\Area;
use moogwai_backoffice\core\component;

/**
 * Load all source files into a temp database table
 */
class load_strings_from_files_step extends step_base {

    const TEMPTABLE = 'app_mintl_temp_strings';

    protected $corepath = '/lang';

    public function process() {
        global $DB, $CFG;

        $area = Area::instance_by_lang($this->processor->langcode);

        // Start loading core files.
        // We allways get the keys from the en variant.
        $component = 'core';
        $this->load_keys_from_files($component, $corepath);
        $this->load_values_from_files($component, $corepath);

        // Now fetch real strings for the language.

        // Then load from physical files of subsystems
        $coresubsystems = component::get_core_subsystems();
        foreach ($coresubsystems as $subsytem => $path) {
            
        }

        // Then load from physical files component by components
    }

    /**
     * Guess with filename if it could be matching a moogwai core lang file.
     * If not, it might be a module name
     */
    protected function guess_is_core_file($filename) {
        global $CFG;

        return file_exists($CFG->dirroot.'/lang/en/'.$filename);
    }

    /**
     * Is the lang file attached to a known subsystem ?
     */
    protected function guess_is_subsystem($basename) {
        $subsystems = component::get_core_subsystems();

        if (in_array($basename, array_keys($subsystems))) {
            return true;
        }

        return false;
    }

    /**
     * ensures all keys from the 'en' pack have been initialized in langpack table.
     */
    protected function load_keys_from_files($component, $componentpath) {
        global $DB;

        $keyiterator = new DirectoryIterator($CFG->dirroot.$componentpath.'/en');

        foreach ($iterator as $fileinfo) {

            $string = []; // Reset string to empty set.
            include($fileinfo->getRealPath());

            $filename = $fileinfo->getFileName();
            $componentfile = ComponentFile::instance($component, $filename);

            // Dump all in langpack table
            foreach ($strings as $key => $value) {
                $params = [
                    'areaid' => $area->id,
                    'componentfileid' => $componentfile->id,
                    'key' => $key,
                ];
                if (!$DB->record_exists(self::TEMPTABLE, $params)) {
                    $record = new StdClass();
                    $record->areaid = $areaid;
                    $record->componentfileid = $componentfile->id;
                    $record->key = $key;
                    $record->value = $value;
                    $DB->insert_record(self::TEMPTABLE, $record);
                }
            }
        }
    }

    /**
     * Load values from files for the target language.
     */
    protected function load_values_from_files($component, $componentpath) {
        global $DB;

        $coreiterator = new DirectoryIterator($CFG->dirroot.$componentpath.'/'.$this->processor->langcode);

        foreach ($coreiterator as $fileinfo) {

            $string = []; // Reset string to empty set.
            include ($fileinfo->getRealPath());

            $filename = $fileinfo->getFileName();
            $componentfile = ComponentFile::instance($component, $filename);

            // Update all strings in langpack table (but only if not locked)
            foreach ($strings as $key => $value) {

                $params->componentfileid = $componentfile->id;
                $params->key = $key;

                if ($record = $DB->get_record(self::PACKTABLE, $params, '*', IGNORE_MISSING)) {
                    if (empty($record->locked)) {
                        $record->value = $value;
                        $DB->update_record(self::PACKTABLE, $record);
                    }
                }
            }
        }
    }
}