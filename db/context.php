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
        'parentcontextlevel' => 'app',
        'objectclass' => '\app_mintl\Area',
        'instanciator' => 'instance',
        'dbtable' => 'app_mintl_area',
    ],
    'plugin' => [
        'contextlevel' => 1010,
        // Component axis : a component is translated in all areas, it belongs to the app, not to an area.
        'parentcontextlevel' => 'app',
        'objectclass' => '\app_mintl\Plugin',
        'instanciator' => 'instance',
        'dbtable' => 'app_mintl_component',
    ],
];