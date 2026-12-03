<?php
// This file is part of Moogwai - private project

namespace app_mintl\steps;

use Exception;
use moogwai_backoffice\utilities\progress_bar;
use app_mintl\ProcessTask;
use app_mintl\Area;
use app_mintl\deepl\api;
use app_mintl\exceptions\MintlTemporaryException;
use moogwai_backoffice\core\output\notification;

/**
 * This step will invoke IA translator service to fill as much
 * missing strings as possible with th available credits.
 * When credits are exhausted, the task stops waiting for a new
 * availability.
 * Only "empty" strings having 'missing' source are processed.
 * "Effectively empty strings from remote source will be kept empty,
 * so will empty strings that have been validated by a contributor.
 */
class get_missings_step extends step_base {

    /**
     * @var int the progress of a single run.
     */
    protected $runprogress = 0;

    /** Verbose control. */
    protected $verbose;

    const MAX_RUN_TIME = 480;

    /**
     * Base source path is where source lang files to parse are located.
     */
    public function __construct(ProcessTask $task, $basesourcepath = null) {
        static $htmlid = 0;

        parent::__construct($task);

        if (!is_null($basesourcepath)) {
            $this->basesourcepath = $basesourcepath;
        } else {
            $this->basesourcepath = $task->get_queue()->get_source_base().'/'.$task->get_langcode();
        }

        $htmlid++;
        $this->progressbar = new progress_bar('app_mintl_missings_'.$htmlid, 500);

        // Shall we exclude from systematic verbosity non debug modes and cron modes.
        $this->verbose = ($CFG->debug == DEBUG_DEVELOPER) && !defined('WEB_CRON_EMULATED_CLI') && !defined('CLI_SCRIPT');
    }

    public function process() {
        global $DB, $OUTPUT;

        $starttime = time();

        if ($this->has_progressbar()) {
            $this->progressbar->create();
        }

        $this->task->get_area()->set_status(Area::PROCESSING);

        $total = $DB->count_records('app_mintl_component_string', ['lang' => $this->task->get_langcode(), 'source' => 'missing']);
        $missingstrings = $DB->get_recordset('app_mintl_component_string', ['lang' => $this->task->get_langcode(), 'source' => 'missing']);

        if ($missingstrings->valid()) {

            $deepl = api::instance();
            echo ("Processing $total records<br/>\n");

            try {

                // process as much as api let you do.
                $i = 0;
                foreach ($missingstrings as $missing) {
                    $i++;
                    $params = ['componentid' => $missing->componentid, 'stringid' => $missing->stringid];
                    $original = $DB->get_field('app_mintl_ref_string', 'original', $params);
                    if ($this->verbose) {
                        echo "Query $i: \"$original\" <br/>";
                    }
                    $langcode = $this->task->get_langcode();
                    $translation = $deepl->query($original, $deepl->transcode($langcode));
                    if ($translation === null) {
                        // Embedded variables were not preserved : keep the string missing rather than storing a bad one.
                        echo "Skipped {$missing->stringid} : embedded variables were not preserved.<br/>\n";
                        continue;
                    }
                    $missing->master = $translation;
                    if ($this->verbose) {
                        echo "Response: \"{$missing->master}\" <br/>";
                    }
                    $missing->source = 'ai';
                    $missing->timemodified = time();
                    $missing->score = 30;
                    $DB->update_record('app_mintl_component_string', $missing);

                    if ($i % 10 == 0) {
                        if ($this->has_progressbar()) {
                            $this->progressbar->update_full($i / $total * 100, get_string('guessingmissings', 'app_mintl'));
                        }
                    }

                    $ticktime = time();
                    if ($ticktime - $starttime > self::MAX_RUN_TIME) {
                        throw new MintlTemporaryException("Self timeout break at ".self::MAX_RUN_TIME." secs.");
                    }
                }

                echo ("Performed $i fetchs<br/>\n");
                $missingstrings->close();
                $progress = 100;
                $this->processstep->set_progress($progress);
            } catch (MintlTemporaryException $ex ) {
                $ai = $DB->count_records('app_mintl_component_string', ['lang' => $this->task->get_langcode(), 'source' => 'ai']);
                $missing = $DB->count_records('app_mintl_component_string', ['lang' => $this->task->get_langcode(), 'source' => 'missing']);
                $progress = round($ai / $missing * 100);
                $this->processstep->set_progress($progress);
                $this->task->update_area();
                $msg = get_string("missingprocesserror", 'app_mintl', $ex->getMessage());
                echo $OUTPUT->notification($msg, notification::NOTIFY_ERROR);
                // Throw again for upper stages.
                throw $ex;
            } catch (Exception $ex) {
                $ai = $DB->count_records('app_mintl_component_string', ['lang' => $this->task->get_langcode(), 'source' => 'ai']);
                $missing = $DB->count_records('app_mintl_component_string', ['lang' => $this->task->get_langcode(), 'source' => 'missing']);
                $progress = round($ai / ($ai + $missing) * 100);
                $this->processstep->set_progress($progress);
                $this->task->update_area();
                // Fatal and other exceptions will pass thru to inform user of the fatal condition.
                throw $ex;
            }
        } else {
            // No Srings Consider step is complete.
            $this->processstep->set_progress(100);
            $this->task->update_area();
        }
    }

    public function has_progressbar() {
        if (defined('CLI_SCRIPT') && CLI_SCRIPT) {
            return false;
        }
        return true;
    }
}