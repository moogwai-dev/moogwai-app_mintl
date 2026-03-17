<?php
// This file is part of Moogwai - private project

/**
 * General controller for tasks.
 *
 * @package   app_mintl
 */
namespace app_mintl\backoffice;

use stdClass;
use Exception;
use moogwai_backoffice\controller_base;
use app_mintl\Area;
use app_mintl\ProcessTask;
use app_mintl\ProcessStep;
use app_mintl\ProcessQueue;
use app_mintl\models\task_model_base;
use app_mintl\exceptions\MintlTemporaryException;
use app_mintl\exceptions\MintlFatalException;

class task_interactive_controller extends controller_base {

    /**
     * Receives data
     * param string $cmd
     * param array $data
     * param object $mform
     */
    public function receive($cmd, $data = null, $mform = null) {
        parent::receive($cmd, $data, $mform);

        switch ($cmd) {
            case 'playstep': {
                $this->data->stepid = required_param('stepid', PARAM_INT);
            }
        }

        $this->received = true;
    }

    /**
     * Process the command.
     */
    public function process() {
        global $USER, $DB, $CFG;

        parent::process();

        switch ($this->cmd) {
            case 'playstep': {
                $step = ProcessStep::instance($this->data->stepid, false); // Load full step object
                try {
                    $oldprogress = $step->progress; // Save our initial progress state.
                    $step->process();
                    $task = $step->get_task();
                    $task->update_progress();
                    // Il we had old progress, this is a replay. Do not
                    // push task forward.
                    if ($oldprogress == 0) {
                        $task->next_step();
                    }
                    if ($task->state == 'init') {
                        $task->set_state('running');
                    }
                } catch (MintlTemporaryException $ex) {
                    echo "Temporary exception ";
                    echo $ex->getMessage();
                    // Something made the process stop, but it will be able
                    // to run later.
/*
                } catch (MintlFatalException $ex) {
                    echo "Fatal exception ";
                    echo $ex->getMessage();
                    if ($CFG->debug == DEBUG_DEVELOPER) {
                        debug_print_backtrace();
                    }
                    // Something made the process stop and is not recoverable without 
                    // action.
*/
                }
                break;
            }
        }
    }

}