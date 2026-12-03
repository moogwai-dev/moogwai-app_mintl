<?php

namespace app_mintl;

use stdClass;
use moogwai_url;
use moogwai_backoffice\core\files\curl;
use moogwai_backoffice\utilities\text;
use moogwai_backoffice\core\context\context_app;

class CountryFlagApi {

    public function get_cached_flag_url($langcode) {

        $transcoding = [
            'en' => 'gb',
            'ar' => 'al',
            'ce' => 'cn',
            'he' => 'il',
            'ja' => 'jp',
            'el' => 'gr',
        ];

        if (array_key_exists($langcode, $transcoding)) {
            $langcode = $transcoding[$langcode];
        }

        $fs = get_file_storage();
        $context = context_app::instance('mintl');

        if (!$fs->file_exists($context->id, 'app_mintl', 'flags', 0, '/', $langcode.'.svg')) {
            $this->cache_flag($langcode);
        }

        $flag = $fs->get_file($context->id, 'app_mintl', 'flags', 0, '/', $langcode.'.svg');
        return moogwai_url::make_pluginfile_url($flag->get_contextid(), $flag->get_component(),
                $flag->get_filearea(), $flag->get_itemid(), $flag->get_filepath(),
                $flag->get_filename(), false, false);
    }

    protected function cache_flag($langcode) {

        $flagurl = $this->get_flag_url($langcode);

        $curl = new curl();
        $flagcontent = $curl->get($flagurl);
        $fs = get_file_storage();
        $context = context_app::instance('mintl');

        $filerec = new StdClass();
        $filerec->contextid = $context->id;
        $filerec->component = 'app_mintl';
        $filerec->filearea = 'flags';
        $filerec->itemid = 0;
        $filerec->filepath = '/';
        $filerec->filename = $langcode.'.svg';

        $fs->create_file_from_string($filerec, $flagcontent);
    }

    /**
     * Get flag and store it in file cache.
     */
    public function get_flag_url($langcode) {

        $config = get_config('app_mintl');

        if (empty($config->countryflagapi)) {
            $config->countryflagapi = 'https://api.api-ninjas.com/v1/countryflag';
        }

        $settings = [];
        $curl = new curl($settings);
        $curl->setHeader('x-api-key: '.$config->countryflagapikey."\n");
        $params = ['country' => text::strtoupper($langcode)];
        $jsonflagdescriptor = $curl->get($config->countryflagapi, $params);
        if (!empty($jsonflagdescriptor)) {
            $desc = json_decode($jsonflagdescriptor);
            return $desc->rectangle_image_url;
        }
    }

}
