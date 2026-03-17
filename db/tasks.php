<?php
// This file is part of Moogwai - private project
/**
 * Scheduled tasks definitions
 *
 * @package   app_mintl
 */

defined('MOOGWAI_INTERNAL') || die();

$tasks = [
    [
        'classname' => 'app_mintl\\task\\update_areas_task',
        'blocking' => 0,
        'minute' => '10',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
    [
        'classname' => 'app_mintl\\task\\process_areas_task',
        'blocking' => 0,
        'minute' => '*/3',
        'hour' => '*',
        'day' => '*',
        'month' => '*',
        'dayofweek' => '*',
    ],
];
