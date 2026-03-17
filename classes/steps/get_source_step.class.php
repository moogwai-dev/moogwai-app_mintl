<?php
// This file is part of Moogwai - private project

namespace app_mintl\steps;

use app_mintl\moodle\lang_installer;
use app_mintl\ProcessTask;
use directoryIterator;
use moogwai_backoffice\core\component;

/**
 * This step will download a langpack from the origin source,
 * dezip it and install it in a temp directory.
 * The langpack ids then postprocessed to clean out all files
 * that are not of interest, after loading strings into the langpack table.
 * Existing strings will not be updated, unless those marked as comming from source.
 */
class get_source_step extends step_base {

    protected $basesourcepath;

    /**
     * Base source path is where source lang files to parse are located.
     */
    public function __construct(ProcessTask $task, $basesourcepath = null) {

        parent::__construct($task);

        if (!is_null($basesourcepath)) {
            $this->basesourcepath = $basesourcepath;
        } else {
            $this->basesourcepath = $task->get_queue()->get_source_base().'/'.$task->get_langcode();
        }
    }

    /**
     * Get a remote source package and install it locally in temp import 
     * location.
     */
    public function process() {
        raise_memory_limit(MEMORY_HUGE);
        $this->fetch_source();
        $this->post_process_filenames();
        $this->processstep->set_progress(100);
    }

    /**
     * Fetch lang pack from the source.
     */
    protected function fetch_source() {
        $langinstaller = new lang_installer($this->task->get_langcode());
        $langinstaller->run();
    }

    /**
     * After source files have been installed in import directory,
     * Let process filenames. Source pack is a flat organisation of files.
     * Files filtering will :
     * - delete all irrelevant component files
     * - rename any 'moodle' sequence in 'moogwai'
     * - identify module names from our registerd component list and rename file acccordingly.
     */
    protected function post_process_filenames() {
        global $DB;

        $namelike = $DB->sql_like('name', ':name');
        $modules = $DB->get_records_select_menu('app_mintl_component', $namelike, ['name' => 'mod_%'], 'name', 'name,id');
        $modnames = array_keys($modules);
        $allcomponent = $DB->get_records_menu('app_mintl_component', [], 'name', 'name,id');

        $iterator = new DirectoryIterator($this->basesourcepath);

        $types = array_keys(component::get_plugin_types());

        foreach ($iterator as $entry) {
            if ($entry->isDir()) {
                continue; // Skip dirs, at least '.' and '..'
            }

            $filename = $entry->getFilename();

            // Add a mod prefix to modules.
            if (in_array('mod_'.$entry->getBasename('.php'), $modnames)) {
                rename($entry->getPath().'/'.$filename, $entry->getPath().'/mod_'.$filename);
                continue;
            }

            // Remove all non relevant plugins.
            // If base name has a '_' then we have a type,plugin. Filter out unkown
            // types.
            $parts = explode('_', $entry->getBasename('.php'));
            if (count($parts) >= 2) {
                $type = array_shift($parts);
                if (!in_array($type, $types)) {
                    echo "Removing unwanted type $filename <br>";
                    unlink($entry->getPath().'/'.$filename);
                }
            }

            // Translate the project name.
            if (preg_match('/moodle/', $filename)) {
                $translatedfilename = str_replace('moodle', 'moogwai', $filename);
                echo "Translating $filename to moogwai<br>";
                rename($entry->getPath().'/'.$filename, $entry->getPath().'/'.$translatedfilename);
            }

        }
    }

}