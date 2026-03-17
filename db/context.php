<?php

// This file is part of Moogwai - private project

/**
 * @package     app_mintl
 */
defined('MOOGWAI_INTERNAL') || die;

define('CONTEXT_APP_MINTL_AREA', 1000);

$contextlevels = [

    'area' => [
        'contextlevel' => 1000,
        'parentcontextlevel' => 'system',
        'objectclass' => '\app_mintl\Area',
        'instanciator' => 'instance',
        'dbtable' => '',
    ],
    'plugin' => [
        'contextlevel' => 1010,
        'parentcontextlevel' => 'area',
        'objectclass' => '\app_mintl\Plugin',
        'instanciator' => 'instance',
        'dbtable' => '',
    ],
];