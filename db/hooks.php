<?php
// This file is part of Moogwai - private project

/**
 * Hook listener callbacks.
 */
defined('MOOGWAI_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \app_mintl\hook\output\after_config::class,
        'callback' => \app_mintl\hook\output\after_config::class . '::callback',
    ],
];
