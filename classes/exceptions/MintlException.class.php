<?php
// This file is part of Moogwai - private project

/**
 * This file contains the base shop exception class all 
 * exceptions in shop should derive from.
 *
 * @package app_mintl
 */

namespace app_mintl\exceptions;

use moogwai_backoffice\exceptions\MoogwaiException;

/**
 * Base exception for all mintl exceptions.
 */
class MintlException extends MoogwaiException {

    public function __construct($errorcode, $a = null, $debuginfo = null) {
        parent::__construct($errorcode, 'core_error', '', $a, $debuginfo);
    }


}
