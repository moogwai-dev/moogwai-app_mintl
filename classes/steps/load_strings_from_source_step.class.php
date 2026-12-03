<?php
// This file is part of Moogwai - private project

namespace app_mintl\steps;

use stdClass;
use DirectoryIterator;
use moogwai_backoffice\utilities\progress_bar;
use moogwai_backoffice\core\component;
use app_mintl\ProcessTask;
use app_mintl\Area;

/**
 * Load/update all source files into a the package database table
 */
class load_strings_from_source_step extends step_base {

    const DESTTABLE = 'app_mintl_component_string';
    const REFTABLE = 'app_mintl_ref_string';

    protected $basesourcepath;

    /**
     * Base source path is where source lang files to parse are located.
     * It must include the langcode part, f.e : $CFG->dataroot.'/importlang/'.$langcode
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
     * Process this step.
     */
    public function process() {
        global $DB;

        if ($this->has_progressbar()) {
            $this->progressbar->create();
        }

        // This is because most remote source files require MOODLE_INTERNAL.
        define('MOODLE_INTERNAL', true);

        // Get all Mintl registered components.
        $components = $DB->get_records_menu('app_mintl_component', [], 'id', 'name,id');

        $iterator = new DirectoryIterator($this->basesourcepath);
        $filecount = 0;
        foreach ($iterator as $fileinfo) {
            if (!$fileinfo->isDot() && !$fileinfo->isDir()) {
                $filecount++;
            }
        }
        $retained = 0;
        $skipped = 0;
        foreach ($iterator as $fileinfo) {

            if ($fileinfo->isDot()) {
                continue;
            }

            if ($fileinfo->isDir()) {
                continue;
            }

            $filename = $fileinfo->getFilename();
            $basename = $fileinfo->getBasename('.php');

            echo "Processing file $basename >> ";

            $string = []; // Reset string to empty set.
            include($fileinfo->getPath().'/'.$filename);

            // Now detect component
            $component = 'core';

            if ($basename == 'moogwai') {
                $component = 'core';
            } else if ($this->guess_is_core_file($filename)) {
                $component = 'core_'.$basename;
            } else {
                // If single word, is a module, but could be a subsystem, f.e. backup, or user.
                if (strpos($fileinfo->getBaseName('.php'), '_') === false) {
                    if ($this->guess_is_subsystem($basename)) {
                        $component = 'moogwai_'.$basename;
                    } else {
                        $component = 'mod_'.$basename;
                    }
                } else {
                    // Real component, or subsystem.
                    $component = $basename;
                }
            }

            // Dump all in string table.
            if (!array_key_exists($component, $components)) {
                echo " ... <span style=\"color:red\">Not eligible component $component.. skipping</span><br>\n";
                $skipped++;
                $this->report_files_progress($retained, $skipped, $filecount);
                continue;
            }
            $componentid = $components[$component];
            echo " <span style=\"color:green\">Loading component $component ($componentid) </span> >> ";

            $i = 0;
            $u = 0;
            $n = 0;
            foreach ($string as $stringid => $value) {
                $params = [
                    'componentid' => $componentid,
                    'stringid' => $stringid,
                    'lang' => $this->task->get_langcode(),
                ];
                if (!$oldrecord = $DB->get_record(self::DESTTABLE, $params)) {
                    $record = new StdClass();
                    $record->componentid = $componentid;
                    $record->lang = $this->task->get_langcode();
                    $record->stringid = $stringid;
                    $record->master = $value;
                    $record->score = 100;
                    $record->source = 'source';
                    $record->locked = 0;
                    $record->validated = 0;
                    $record->timemodified = time();
                    $DB->insert_record(self::DESTTABLE, $record);
                    $i++;
                } else {
                    // Update string if it has moved in source (or missing) and
                    // has not been changed by other method in meanwhile.
                    if ($oldrecord->source == 'source' || $oldrecord->source == 'missing') {
                        $oldrecord->master = $value;
                        $oldrecord->source = 'source';
                        $DB->update_record(self::DESTTABLE, $oldrecord);
                        $u++;
                    } else {
                        $n++;
                    }
                }
            }
            echo " processed: $i adds, $u updates, $n ignores >> ";

            $sql = "
                SELECT COUNT(*) FROM
                    {".self::DESTTABLE."}
                WHERE
                    componentid = ? AND
                    lang = ? AND
                    stringid NOT IN (
                        SELECT
                            stringid
                        FROM
                            {".self::REFTABLE."}
                        WHERE
                            componentid = ?
                    )
            ";
            $todelete = $DB->get_field_sql($sql, [$componentid, $this->task->get_langcode(), $componentid]);

            // finally cleanup all keys that are NOT in ref table.
            $sql = "
                DELETE FROM
                    {".self::DESTTABLE."}
                WHERE
                    componentid = ? AND
                    lang = ? AND
                    stringid NOT IN (
                        SELECT
                            stringid
                        FROM
                            {".self::REFTABLE."}
                        WHERE
                            componentid = ?
                    )
            ";

            echo " Cleaning component $component ($todelete removed)<br>\n";
            $DB->execute($sql, [$componentid, $this->task->get_langcode(), $componentid]);

            $retained++;
            $this->report_files_progress($retained, $skipped, $filecount);
        }

        // Add missing keys from reftable.
        $missingsql = "
            SELECT DISTINCT
                rs.stringid,
                CAST(rs.componentid AS UNSIGNED) AS componentid
            FROM
                {app_mintl_ref_string} rs
            LEFT JOIN
                {app_mintl_component_string} cs
            ON
                rs.stringid = cs.stringid AND
                CAST(rs.componentid AS UNSIGNED) = cs.componentid AND
                cs.lang = ?
            WHERE
                cs.id IS NULL
        ";
        $missingstrings = $DB->get_recordset_sql($missingsql, [$this->task->get_langcode()]);
        if ($missingstrings->valid()) {
            $i = 0;
            foreach ($missingstrings as $missingrecord) {
                // Ref table may hold duplicates or case variants: never insert twice a same key.
                $keyparams = [
                    'componentid' => $missingrecord->componentid,
                    'stringid' => $missingrecord->stringid,
                    'lang' => $this->task->get_langcode(),
                ];
                if ($DB->record_exists(self::DESTTABLE, $keyparams)) {
                    continue;
                }
                // Add missing strings to be resolved.
                $record = new StdClass();
                $record->lang = $this->task->get_langcode();
                $record->componentid = $missingrecord->componentid;
                $record->stringid = $missingrecord->stringid;
                $record->master = '';
                $record->score = 100;
                $record->source = 'missing';
                $record->locked = 0;
                $record->validated = 0;
                $record->timemodified = time();
                $DB->insert_record(self::DESTTABLE, $record);
                $i++;
            }
            echo "All components : $i new strings inserted<br>\n";
            $missingstrings->close();
        }

        // All files are processed, whatever their status : the bar is full.
        $this->report_files_progress($retained, $skipped, $filecount, true);

        $this->task->update_area();
        $this->task->get_area()->set_status(Area::PREPARED);
    }

    /**
     * Publishes the progress of the file processing : the whole bar stands for all the files
     * of the source, split between retained files and files that are not eligible components.
     * @param int $retained files loaded
     * @param int $skipped files ignored
     * @param int $total all files of the source
     * @param bool $final force 100%
     */
    protected function report_files_progress($retained, $skipped, $total, $final = false) {
        $total = max(1, $total);
        $progress = $final ? 100 : min(99, (int) floor(($retained + $skipped) / $total * 100));
        if ($this->has_progressbar()) {
            $this->progressbar->update_full($progress, get_string('processingfiles', 'app_mintl'));
        }
        $this->processstep->set_stats($total, [['retained', $retained], ['skipped', $skipped]]);
        $this->processstep->set_progress($progress);
    }

    /**
     * Set or un set the progressbar.
     */
    public function set_progressbar($set = true) {
        if ($set) {
            $this->progressbar = new progress_bar('', 500, false);
        } else {
            $this->progressbar = null;
        }
    }

    /**
     * Do we have enabled our progressbar ? 
     */
    public function has_progressbar() {
        return !is_null($this->progressbar);
    }

    /**
     * Guess with filename if it could be matching a moogwai core lang file.
     * If not, it might be a module name.
     * @param string $filename a core string filename.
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

    public function can_replay() {
        return true;
    }

}