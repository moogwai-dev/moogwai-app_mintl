<?php
// This file is part of Moogwai - private project

namespace app_mintl\deepl;

use app_mintl\exceptions\MintlException;
use app_mintl\placeholder_guard;
use moogwai_backoffice\utilities\text;

/**
 * Api to Deepl using Curl Translator
 * @package   app_mintl
 */
class api {

    /** @var int $requestcredits, shared by all tasks */
    protected static $requestcredits;

    /** @var int $translator, shared by all tasks */
    protected $translator;

    protected function __construct() {
        $config = get_config('app_mintl');

        if (!isset(self::$requestcredits)) {
            self::$requestcredits = $config->requestcredits;
        }

        $this->translator = new Translator($config->deeplsecret);
    }

    /**
     * Singleton instanciator.
     */
    public static function instance() {
        static $API;

        if (!isset($API)) {
            $API = new api();
        }

        return $API;
    }

    /**
     * Queries for text translation.
     * @return string|null the translation, or null when it could not preserve the embedded variables.
     * @throws MintlTemporaryException or MintlFatalException
     */
    public function query($str, $lang) {

        $config = get_config('app_mintl');

        $options = [
            'context' => 'generic web UI application purpose'
        ];

        // Embedded variables ({$a->name}) are protected from the HTML handling of the service.
        [$protected, $variables] = placeholder_guard::protect($str);
        $result = $this->translator->translateText($protected, 'en', $lang, $options);
        $result = placeholder_guard::restore($result, $variables);
        if ($result === null) {
            // A variable was lost : the result is not reliable.
            return null;
        }
        return placeholder_guard::repair($str, $result);
    }

    /**
     * Get usage stats.
     */
    public function getUsage() {
        return $this->translator->getUsage();
    }

    /**
     * to resolve moogwai vs. deepl language definitions.
     * @param int $langcode
     * @return Deepl adapted langcode.
     */
    public function transcode($langcode) {

        $transcoding = [
        ];

        if (array_key_exists($langcode, $transcoding)) {
            $langcode = $transcoding[$langcode];
        }

        if (!in_array(text::strtoupper($langcode), $this->available_languages())) {
            throw new MintlException("Unupported AI langage");
        }

        return $langcode;
    }

    public function available_languages() {
        $availables = [
            'BG', 'CS', 'DA', 'DE', 'EL', 'ES', 'ET', 'FI', 'FR', 'HU', 'ID', 'IT', 'JA',
            'KO', 'LT', 'LV', 'NB', 'NL', 'PL', 'PT', 'RO', 'RU', 'SK', 'SV', 'TR', 'UK', 
            'ZH',
        ];
        return $availables;
    }
}