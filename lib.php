<?php
// This file is part of Moogwai - private project
/**
 * @package     app_mintl
 */
defined('MOOGWAI_INTERNAL') || die();

use app_mintl\Area;

/**
 * phpcs:disable moogwai.Commenting.ValidTags.Invalid
 */

/**
 * Standard pluginfile
 * @param object $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @SuppressWarnings(PHPMD.UnusedFormalParameter)
 */
function app_mintl_pluginfile($context, $filearea, $args, $forcedownload, array $options = []) {
    global $DB;

    $areas = app_mintl_get_file_areas();

    // Filearea must contain a real area.
    if (!isset($areas[$filearea])) {
        return false;
    }

    $itemid = (int)array_shift($args);

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/$context->id/app_mintl/$filearea/$itemid/$relativepath";

    if (!$file = $fs->get_file_by_hash(sha1($fullpath))) {
        // Try getting an old file when shop was a block.

        $filerec = new Stdclass;
        $filerec->contextid = $context->id;
        $filerec->component = 'app_mintl';
        $filerec->filearea = $filearea;
        $filerec->itemid = $itemid;
        $filerec->filepath = str_replace('//', '/', '/'.dirname($relativepath).'/');
        $filerec->filename = basename($relativepath);

        $file = $fs->create_file_from_storedfile($filerec, $oldfile);
    } else {
        if ($file->is_directory()) {
            return false;
        }
    }

    // Finally send the file.
    $forcedownload = true;
    send_stored_file($file, 0, 0, $forcedownload, $options); // Download MUST be forced - security!
}

/**
 * maps back all used fileareas to the table where the
 * item entity resides
 */
function app_mintl_get_file_areas() {
    return [
        'areadescription' => '\\app_mintl\\Area',
        'langpack' => 'app_mintl',
        'originlangpack' => 'app_mintl',
        'flags' => 'app_mintl',
    ];
}

function app_mintl_role_archetypes() {
    $archetypes = [
        'areamanager' => 'manager',
    ];

    return $archetypes;
}

/**
 * Add and register the deepl autoloader.
 */
function app_mintl_after_config() {
    global $CFG;
    include_once($CFG->dirroot.'/app/mintl/classes/deepl/vendor/autoload.php');
}

/**
 * Provide extra libs to general classloader.
 */
function app_mintl_loadable_libs() {
    /*
    $libs = [
        'psr4namespaces' => [
            'DeepL' => 'app/mintl/classes/deepl/vendor/deeplcom/deepl-php/src',
        ],
    ];
    return $libs;
    */
    return [];
}