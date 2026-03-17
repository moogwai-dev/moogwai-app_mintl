<?php
// This file is part of Moogwai - private project

/**
 * Privacy Subsystem implementation for app welcome.
 *
 * @package     app_mintl
 */

namespace app_mintl\privacy;

use moogwai_privacy\local\metadata\null_provider;

/**
 * Privacy Subsystem for auth_db implementing null_provider.
 */
class provider implements null_provider {

    /**
     * Get the language string identifier with the component's language
     * file to explain why this plugin stores no data.
     *
     * @return  string
     */
    public static function get_reason() : string {
        return 'privacy:metadata';
    }
}