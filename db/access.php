<?php

// This file is part of Moogwai - private project

/**
 * @package app_mintl
 */
defined('MOOGWAI_INTERNAL') || die;

define('CONTEXT_APP_MINTL_AREA', 1000);
define('CONTEXT_APP_MINTL_PLUGIN', 1010);

$capabilities = [

    /*
     * People having this capability will be able to manage a subscription instance
     */
    'app/mintl:managetranslators' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_MINTL_AREA,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to manage strings in a store
     */
    'app/mintl:managestrings' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_MINTL_PLUGIN,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to launch area processing
     */
    'app/mintl:processarea' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_MINTL_AREA,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to launch area initialisation
     */
    'app/mintl:initarea' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_APP_MINTL_AREA,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

    /*
     * People having this capability will be able to export the local strings of a language
     */
    'app/mintl:export' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_APP_MINTL_AREA,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ]
    ],

];