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

class task_controller extends controller_base {

    /**
     * Receives data
     * param string $cmd
     * param array $data
     * param object $mform
     */
    public function receive($cmd, $data = null, $mform = null) {
        parent::receive($cmd, $data, $mform);

        switch ($cmd) {
            case 'add': {
                $this->data = $data;
                break;
            }

            case 'pause':
            case 'resume':
            case 'delete': {
                $this->data->taskid = required_param('taskid', PARAM_INT);
                break;
            }

            case 'skipstep': {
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
            case 'add': {

                if (ProcessQueue::count_tasks() >= ProcessQueue::MAXPROCESSES) {
                    return get_string('maxqueuereached', 'app_mintl', ProcessQueue::MAXPROCESSES);
                }

                $area = Area::instance_by_lang($this->data->langcode);

                $rec = new StdClass();
                $rec->areaid = $area->id;
                $rec->userid = $USER->id;
                $rec->state = 'init';
                $rec->currentstepid = 0; // Unstarted.
                $rec->globalprogress = 0;
                $rec->timecreated = time();
                $rec->timestarted = 0;
                $rec->timelastactivity  = 0;
                $taskid = $DB->insert_record('app_mintl_process_task', $rec);
                $queue = ProcessQueue::instance();
                $task = ProcessTask::instance($taskid, false);
                $task->set_queue($queue);

                // Now get task model and install it.
                $taskmodel = task_model_base::get_model($this->data->taskmodel);
                $steps = $taskmodel->get_db_steps($task); // Get an array of ProcessStep.
                foreach ($steps as &$step) {
                    $step->save();
                }
                // Set first step as current.
                $task->currentstepid = $steps[0]->id;
                $task->save();
                break;
            }

            case 'delete': {
                $DB->delete_records('app_mintl_process_step', ['taskid' => $this->data->taskid]);
                $DB->delete_records('app_mintl_process_task', ['id' => $this->data->taskid]);
                break;
            }

            case 'pause': {
                $DB->set_field('app_mintl_process_task', 'state', 'paused', ['id' => $this->data->taskid]);
                break;
            }

            case 'resume': {
                $DB->set_field('app_mintl_process_task', 'state', 'running', ['id' => $this->data->taskid]);
                break;
            }

            case 'delete': {
                $DB->delete_records('app_mintl_process_step', ['taskid' => $this->data->taskid]);
                $DB->delete_records('app_mintl_process_task', ['id' => $this->data->taskid]);
                break;
            }

            case 'skipstep': {
                $step = ProcessStep::instance($this->data->stepid, false); // Load full step object
                $step->set_progress(100);
                $task = $step->get_task();
                $task->next_step();
                break;
            }

            default:
                return false;
        }

        // Something as processed.
        return true;
    }

}