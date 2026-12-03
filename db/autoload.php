<?php
// This file is part of Moogwai - private project

/**
 * Extra namespaces the plugin provides to the class loader (see moogwai_autoload()).
 *
 * @package    app_mintl
 */
defined('MOOGWAI_INTERNAL') || die();

$autoload = [
    // Disabled : the DeepL library is loaded by its own vendor autoloader.
    // 'psr4namespaces' => [
    //     'DeepL' => 'app/mintl/classes/deepl/vendor/deeplcom/deepl-php/src',
    // ],
];
