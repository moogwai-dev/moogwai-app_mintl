<?php
// This file is part of Moogwai - private project

namespace app_mintl\steps;

use moogwai_backoffice\filestorage\zip_packer;
use DirectoryIterator;
use app_mintl\ProcessTask;
use app_mintl\Area;
use moogwai_backoffice\utilities\progress_bar;
use app_mintl\exceptions\MintlTemporaryException;
use app_mintl\exceptions\MintlFatalException;
use moogwai_backoffice\core\lock\lock_config;

/**
 * Builds a downloadable package in package storage.
 */
class build_package_step extends step_base {

    /** @var where to store checkouted files */
    protected $checkoutpath;

    /** @var where to store build packages, ready to install */
    protected $storagepath;

    public function __construct(ProcessTask $task, $checkoutpath = null) {

        parent::__construct($task);

        if (!empty($checkoutpath)) {
            $this->checkoutpath = $checkoutpath;
        } else {
            $this->checkoutpath = $task->get_queue()->get_checkout_base().'/'.$task->get_langcode();
        }

        if (!empty($storagepath)) {
            $this->storagepath = $storagepath;
        } else {
            $this->storagepath = $task->get_queue()->get_storage_base();
        }

        if ($CFG->allow_external_locations) {
            if (!preg_match('#^'.$CFG->dataroot.'#', $this->storagepath)) {
                throw new MoogwaiException("Storage dir not correctly positionned. ");
            }
        }

        if (!is_dir($this->storagepath)) {
            mkdir($this->storagepath, 0777);
        }

        $this->set_progressbar(true);
    }

    /**
     * Builds the zip archive fom checkout dir.
     */
    public function process() {
        global $DB, $CFG;

        if ($this->has_progressbar()) {
            $this->progressbar->create();
        }

        $zippacker = new zip_packer();

        $iterator = new DirectoryIterator($this->checkoutpath);
        $zipfilelist = [];
        if ($iterator->valid()) {
            foreach ($iterator as $entry) {
                if ($entry->isDot()) {
                    continue;
                }

                // Note that string fils must be indexed in archive in the component directory.
                // This is due to the component_installer general process.
                $zipfilelist[$this->task->get_langcode().'/'.$entry->getFilename()] = $entry->getPath().'/'.$entry->getFilename();
            }
        }

        $majorversion = moogwai_major_version(true);

        if (!is_dir($this->storagepath.'/'.$majorversion)) {
            mkdir($this->storagepath.'/'.$majorversion, 0777);
        }

        $outputfile = $this->storagepath.'/'.$majorversion.'/'.$this->task->get_langcode().'.zip';
        echo "Writing archive to $outputfile<br>";
        $zippacker->archive_to_pathname($zipfilelist, $outputfile, true, null); // @TODO : implement progress.

        // Calculating md5
        if (!file_exists($outputfile)) {
            throw new MintlFatalException();
        }
        $file = file_get_contents($outputfile);
        $md5 = md5($file);

        $this->update_md5($majorversion, $md5, $this->task->get_langcode());

        if ($this->has_progressbar()) {
            $this->progressbar->update_full(100, get_string('packing', 'app_mintl'));
        }
        $this->processstep->set_progress(100);
        $this->task->get_area()->set_status(Area::AVAILABLE);
    }

    /**
     * Set or un set the progressbar.
     */
    public function set_progressbar($set = true) {
        static $htmlid;

        $htmlid++;

        if ($set) {
            $this->progressbar = new progress_bar('app_mintl_checkout_'.$htmlid, 500, false);
        }
    }

    /**
     * Do we have enabled our progressbar ?
     */
    public function has_progressbar() {
        if (defined('CLI_SCRIPT' && CLI_SCRIPT)) {
            return false;
        }
        return true;
    }

    /**
     * Updates the md5 sum og the language pack.
     * @param string $majorversion (X.Y)
     * @param string $md5 dm5 sum of langpack zip.
     * @param string $langcode 2-letters lang code.
     */
    protected function update_md5($majorversion, $md5, $langcode) {

        $locktype = 'app_mintl_build_package';
        $lockfactory = lock_config::get_lock_factory($locktype);

        $md5file = $this->storagepath.'/'.$majorversion.'/languages.md5';
        $timeout = 5;

        if ($lock = $lockfactory->get_lock($md5file, $timeout)) {

            // Updating md5 langpack info.
            $md5arr = file($md5file);
            $found = false;
            $outbuffer = '';
            foreach ($md5arr as $langline) {
                if (!preg_match('/^\\w/', $langline)) {
                    continue;
                }
                $lang = $matches[1];
                $langmd5 = $matches[2];
                $langname = $matches[3];
                $langlocalname = $matches[4];
                if ($lang == $langcode) {
                    // Update md5 in place
                    $outbuffer .= $langcode.','.$md5.','.$langname.' / '.$langlocalname."\n";
                    $found = true;
                } else {
                    $outbuffer .= $langline."\n";
                }
            }

            if (!$found) {
                $sm = get_string_manager();
                $langname = $sm->get_lang_name($langcode);
                $langlocalname = $sm->get_localized_langconfig($langcode); // call default key.
                $outbuffer .= $langcode.','.$md5.','.$langname.' / '.$langlocalname."\n";
            }

            echo "Opening $md5file<br/> ";
            if ($MD5 = fopen($md5file, 'w')) {
                echo "Writing MD5 as $md5file<br/> ";
                fputs($MD5, $outbuffer);
                fclose($MD5);
            }

            $lock->release();
        } else {
            throw new MintlTemporaryException("MD5 Langpacks update timeout");
        }
    }

    public function can_replay() {
        return true;
    }

}
