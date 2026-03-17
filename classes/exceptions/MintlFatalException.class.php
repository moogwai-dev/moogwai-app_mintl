<?php
// This file is part of Moogwai - private project

/**
 * @package app_mintl
 */

namespace app_mintl\exceptions;

/**
 * An exception occured that tells the task was stopped with a fatal error and
 * cannot resume.
 */
class MintlFatalException extends MintlException {

    public function __construct($errorcode, $a = null, $debuginfo = null) {
        parent::__construct($errorcode, $a, $debuginfo);
    }


}
