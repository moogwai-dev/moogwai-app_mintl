<?php
// This file is part of Moogwai - private project

/**
 * Exception of the moodle lang installer
 *
 * @package     app_mintl
 */
namespace app_mintl\moodle;

defined('MOOGWAI_INTERNAL') || die;

use app_mintl\exceptions\MintlFatalException;

/**
 * Exception thrown by {@link lang_installer}
 */
class lang_installer_exception extends MintlFatalException {

    public function __construct($errorcode, $debuginfo = null) {
        parent::__construct($errorcode, '', $debuginfo);
    }
}
