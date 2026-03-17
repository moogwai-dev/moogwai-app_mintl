<?php
// This file is part of Moogwai - private project

namespace app_mintl\models;

use app_mintl\ProcessTask;
use app_mintl\ProcessStep;

/**
 * The task model base serves as base class for all other model concrete descriptions
 * A task model provides a pattern of steps that will need to be setup when a task of this model
 * is created. It serves as factory for tasks being queued.
 */
abstract class task_model_base {

    protected $stepdefs;

    /**
     * Accessor to definitions.
     */
    public function get_step_definitions() {
        return $this->stepsdefs;
    }

    /**
     * Builds the step stack to pass to a new task based on this model.
     */
    public function get_steps(ProcessTask $task) {

        $steps = [];
        foreach ($this->stepdefs as $stepclass) {
            $fullstepclass = 'app_mintl\\steps\\'.$stepclass;
            $steps[] = new $fullstepclass($task);
        }

        return $steps;
    }

    /**
     * Builds the step stack to pass to a new task based on this model.
     */
    public function get_db_steps(ProcessTask $task) {

        $steps = [];
        foreach ($this->stepdefs as $stepclass) {
            $step = ProcessStep::instance(0);
            $step->stepclass = $stepclass;
            $step->taskid = $task->id;
            $steps[] = $step;
        }

        return $steps;
    }

    /**
     * Each concrete model will define which steps to assemble
     * in the model.
     */
    abstract function define_steps();

    // Add a step to the stack.
    public function add_step(string $stepclass) {
        $this->stepdefs[] = $stepclass;
    }

    // Deletes a step to the stack.
    public function delete_step($ix) {
        unset($this->stepdefs[$ix]);
    }

    /*
     * A factory function that gets an instance of a model
     * @param string $modelname
     */
    public static function get_model($modelname) {
        $classname = 'app_mintl\\models\\'.$modelname.'_model';

        $model = new $classname();
        $model->define_steps();
        return $model;
    }
}
