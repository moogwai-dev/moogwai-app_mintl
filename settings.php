<?php
// This file is part of Moogwai - private project

/**
 * Standard settings for local shop.
 *
 * @package   app_shop
 */
defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\admin\pages\setting_page;
use moogwai_backoffice\core\admin\setting\{heading, config_text, config_select};
use moogwai_backoffice\core\admin\setting\{config_stored_file, config_checkbox};
use app_shop_pro\pro_manager;
use app_shop\shoppaymode;

if ($hassiteconfig) {

    $settings = new setting_page('appsettingmintl', get_string('pluginname', 'app_mintl'));
    $ADMIN->add('appplugins', $settings);

    $str = get_string('gotofront', 'app_mintl');
    $fronturl = new moogwai_url('/app/mintl/index.php');
    $content .= "<a href=\"".$fronturl."\">$str</a>";
    $settings->add(new heading('frontoffice', get_string('frontoffice', 'app_mintl'), $content));

    $settings->add(new heading('globalsettings', get_string('globalsettings', 'app_mintl'), ''));

    $key = 'app_mintl/deeplsecret';
    $label = get_string('configdeeplsecret', 'app_mintl');
    $desc = get_string('configdeeplsecret_desc', 'app_mintl');
    $default = '';
    $settings->add(new config_text($key, $label, $desc, $default, PARAM_TEXT, 80));

    // Hardcoded in DeepL API
    $key = 'app_mintl/deeplendpoint';
    $label = get_string('configdeeplendpoint', 'app_mintl');
    $desc = get_string('configdeeplendpoint_desc', 'app_mintl');
    $default = 'https://api.deepl.com/v2/';
    $settings->add(new config_text($key, $label, $desc, $default, PARAM_TEXT, 80));

    $key = 'app_mintl/deeplcreditsbymonth';
    $label = get_string('configdeeplcreditsbymonth', 'app_mintl');
    $desc = get_string('configdeeplcreditsbymonth_desc', 'app_mintl');
    $default = 10000;
    $settings->add(new config_text($key, $label, $desc, $default, PARAM_TEXT, 80));

    $key = 'app_mintl/moodlemajorversion';
    $label = get_string('configmoodlemajorversion', 'app_mintl');
    $desc = get_string('configmoodlemajorversion_desc', 'app_mintl');
    $default = '4.1';
    $settings->add(new config_text($key, $label, $desc, $default, PARAM_TEXT, 10));

    $key = 'app_mintl/countryflagapi';
    $label = get_string('configcountryflagapi', 'app_mintl');
    $desc = get_string('configcountryflagapi_desc', 'app_mintl');
    $default = 'https://api.api-ninjas.com/v1/countryflag';
    $settings->add(new config_text($key, $label, $desc, $default, PARAM_TEXT, 80));

    $key = 'app_mintl/countryflagapikey';
    $label = get_string('configcountryflagapikey', 'app_mintl');
    $desc = get_string('configcountryflagapikey_desc', 'app_mintl');
    $default = '';
    $settings->add(new config_text($key, $label, $desc, $default, PARAM_TEXT, 32));
}
