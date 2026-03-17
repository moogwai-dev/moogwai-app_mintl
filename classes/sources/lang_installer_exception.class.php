<?php
// This file is part of Moogwai - private project

namespace app_mintl\sources;

use moogwai_backoffice\exceptions\MoogwaiException;

/**
 * Exception thrown by {@link lang_installer}
 */
class lang_installer_exception extends MoogwaiException {

    public function __construct($errorcode, $debuginfo = null) {
        parent::__construct($errorcode, 'core_error', '', null, $debuginfo);
    }
}
