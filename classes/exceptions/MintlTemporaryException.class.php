<?php
// This file is part of Moogwai - private project

/**
 * @package app_mintl
 */

namespace app_mintl\exceptions;

/**
 * An exception that tells the task must stop temporarily because lack of resources, credits or time
 * but can continue at the next turn.
 */
class MintlTemporaryException extends MintlException {

    public function __construct($errorcode, $a = null, $debuginfo = null) {
        parent::__construct($errorcode, $a, $debuginfo);
    }


}
