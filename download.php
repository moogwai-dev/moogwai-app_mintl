<?php
// This file is part of Moogwai - Private project

/**
 * Entry point for downloading langpacks and metadata
 *
 */

require(dirname(dirname(dirname(__FILE__))).'/config.php');
require_once($CFG->dirroot.'/lib/configonlylib.php');

use moogwai_backoffice\exceptions\MoogwaiException;

if ($CFG->slasharguments) {
    $langpath = min_get_slash_argument(true);
    if (!preg_match('#^/langpacks/[0-9]+\.[0-9]+/\w+\.(zip|md5)$#', $langpath)) {
        throw new MoogwaiException("Not expected langpack path in query");
    }
    $parts = explode('/', $langpath);
    array_shift($parts);
    array_shift($parts); // Unused, hardwired langpacks path to avoid general access
    $version = array_shift($parts);
    $langfile = array_shift($parts);
} else {
    $version = required_param('version', PARAM_TEXT);
    $langfile = required_param('langfile', PARAM_FILE);
}

// Strict validation, whatever the way the parameters were received (no path traversal).
if (!preg_match('/^[0-9]+\.[0-9]+$/', $version) || !preg_match('/^\w+\.(zip|md5)$/', $langfile)) {
    throw new MoogwaiException("Not expected langpack path in query");
}

$path = $CFG->dataroot.'/langpacks/'.$version;

if (!file_exists($path.'/'.$langfile)) {
    throw new MoogwaiException("This file does not exist");
}

send_file($path.'/'.$langfile, $langfile, null , 0, false, true, '', false, []);
