<?php
// This file is part of Moogwai - private project

namespace app_mintl\deepl;

use moogwai_backoffice\core\files\curl;
use app_mintl\exceptions\MintlFatalException;
use app_mintl\exceptions\MintlTemporaryException;

/**
 * Manage backup files
 * @package   app_mintl
 */
class Translator {

    public function translateText($str, $from, $to, $options = []) {
        global $CFG;

        $config = get_config('app_mintl');
        $curl = new curl(['proxy' => true]);

        $header = [
            'Authorization: DeepL-Auth-Key '.$config->deeplsecret,
            'Content-Type: application/json',
        ];

        $curl->setHeader($header);

        $params = [
            'text' => [$str],
            'source_lang' => $from,
            'target_lang' => $to,
            'model_type' => 'latency_optimized', // @TODO Put in settings to improve.
            'preserve_formatting' => true,
            'formality' => 'prefer_more',
            'show_billed_characters' => true,
            'tag_handling' => 'html',
        ];
        if (array_key_exists('context', $options)) {
            $params['context'] = $options['context'];
        }

        if (!preg_match('/^https?\\:/', $config->deeplendpoint)) {
            throw new MintlFatalException("Deepl End Point seems not properly configured ");
        }

        if ($CFG->debug == DEBUG_DEVELOPER) {
            echo 'Posting to '.$config->deeplendpoint."/translate <br/>\n";
        }
        $result = $curl->post($config->deeplendpoint.'/translate', json_encode($params));

        if (!$result) {
            $info = $curl->get_info();
            switch ($info['http_code']) {
                case 400: {
                    echo '<pre>';
                    echo json_encode($params)."\n";
                    print_r($curl->get_info());
                    echo '</pre>';
                    throw new MintlFatalException("Bad Deepl Response ".$curl->get_errno());
                    break;
                }
                case 403: {
                    throw new MintlFatalException("Authorisation failed. Check settings and account data.");
                    break;
                }
                case 404: {
                    throw new MintlFatalException("Resource not found.");
                    break;
                }
                case 413: {
                    throw new MintlFatalException("Request size too big.");
                    break;
                }
                case 429:
                case 529: {
                    throw new MintlTemporaryException("Too many requests.");
                    break;
                }
                case 456: {
                    throw new MintlTemporaryException("Quota exceeded.");
                    break;
                }
                case 504: {
                    throw new MintlTemporaryException("Quota exceeded.");
                    break;
                }
                default: 
                    throw new MintlFatalException("Resource not found. HTTP: ".$info['http_code']);
            }
        }
        $response = json_decode($result);
        if (empty($response)) {
            throw new MintlFatalException("Response not understandable (json): ".$curl->get_raw_response());
        }

        if (!empty($response->message)) {
            // Sometime, http 456 error code not catched by curl info...
            if ($response->message == "Quota Exceeded") {
                throw new MintlTemporaryException("Quota Exceeded");
            } else {
                throw new MintlFatalException("Message from DeepL : ".$response->message);
            }
        }

        return $response->translations[0]->text;
    }

    public function get_usages() {
    }

    public function get_target_languages() {
        
    }
}