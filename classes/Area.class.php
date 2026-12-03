<?php

namespace app_mintl;

use stdClass;
use moogwai_backoffice\exceptions\MoogwaiException;
use moogwai_backoffice\exceptions\CodingException;
use app_mintl\context\context_area;

/**
 * An area manages one single langpack for a specific language.
 */
class Area extends DBObject {

    /** The area context for checking permissions */
    protected $context;

    /** @var supported language areas (additionaly to en) */
    static $SUPPORTEDAREAS = [
        'es', 'fr', 'de', 'it', 'tr', 'cn', 'he', 'ja', 'pt', 'ru', 'pl', 'el', 'ar', 
    ];

    static $AREAS = []; // internal memory cache.

    /** @var the area exists, but has never been initialized */
    const NOTINITIALIZED = 0;

    /** @var a source package has been retreived and deployed in moogwaidata/importlang */
    const RETREIVED = 1;

    /** @var the source package is being analyzed and keys are initialized with translation strings from source */
    const PREPARED = 2;

    /** @var the source package is being edited by a user. the old version is still accessible. */
    const EDITING = 3;

    /** @var IA is invoked to find possible translation for missing strings (empty keys, not empty in reference) */
    const PROCESSING = 4;

    /** @var all the strings are written back in files and the pack zip archive is reforged */
    const PACKING = 5;

    /** @var the pack is available, and no production action is active */
    const AVAILABLE = 6;

    /** @var the pack is the reference*/
    const REFERENCE = 7;

    /** @var the pack is administratively unavailable */
    const UNAVAILABLE = -1;

    protected function __construct($idorrecord, $light = false) {
        parent::__construct($idorrecord, 'app_mintl_area');

        $this->context = context_area::instance($this->record->id);
    }

    /**
     * Instanciation.
     */
    public static function instance($id) {
        global $DB;

        $langcode = $DB->get_field('app_mintl_area', 'lang', ['id' => $id]);

        if (!array_key_exists($langcode, self::$AREAS)) {
            self::$AREAS[$langcode] = new Area($id);
        }

        return self::$AREAS[$langcode];
    }

    /**
     * Get an instance of Area. Create it if missing.
     */
    public static function instance_by_lang($langcode) {
        global $DB;

        $id = $DB->get_field('app_mintl_area', 'id', ['lang' => $langcode]);

        if (!$id) {
            if (($langcode != 'en') && !in_array($langcode, self::$SUPPORTEDAREAS)) {
                throw new MoogwaiException("Lang code $langcode not found");
            } else {
                $arearec = new StdClass();
                $arearec->lang = $langcode;
                $arearec->status = 0;
                $arearec->stringscount = 0;
                $arearec->sourcecount = 0;
                $arearec->iacount = 0;
                $arearec->contribcount = 0;
                $arearec->downloads = 0;
                $id = $DB->insert_record('app_mintl_area', $arearec);

                // Let continue by normal instanciation.
            }
        }

        if (!array_key_exists($langcode, self::$AREAS)) {
            self::$AREAS[$langcode] = new Area($id);
        }

        return self::$AREAS[$langcode];
    }

    /**
     * @param int $status
     */
    public function set_status($status) {
        if (!is_int($status)) {
            throw new CodingException("Bad status type");
        }
        if (($status < -1) || ($status > 6)) {
            throw new CodingException("Status out of bounds");
        }
        $this->status = $status;
        $this->save();
    }

    /**
     * @param string $info 'name' or 'icon'
     */
    public function get_status($info = 'name') {
        global $OUTPUT;

        $notinitializedstr = get_string('notinitialized', 'app_mintl');
        $retreivedstr = get_string('retreived', 'app_mintl');
        $preparingstr = get_string('preparing', 'app_mintl');
        $editingstr = get_string('editing', 'app_mintl');
        $processingstr = get_string('processing', 'app_mintl');
        $packingstr = get_string('packing', 'app_mintl');
        $referencestr = get_string('reference', 'app_mintl');
        $availablestr = get_string('available', 'app_mintl');
        $unavailablestr = get_string('unavailable', 'app_mintl');

        switch($this->status) {
            case self::NOTINITIALIZED: {
                if ($info == 'name') {
                    return $notinitializedstr;
                }
                return $OUTPUT->pix_icon('i/uncheckedcircle', $notinitializedstr);
            }
            case self::RETREIVED: {
                if ($info == 'name') {
                    return $retreivedstr;
                }
                return $OUTPUT->pix_icon('t/import', $retreivedstr);
            }
            case self::PREPARED: {
                if ($info == 'name') {
                    return $preparedstr;
                }
                return $OUTPUT->pix_icon('t/admin.gif', $preparedstr);
            }
            case self::EDITING: {
                if ($info == 'name') {
                    return $editingstr;
                }
                return $OUTPUT->pix_icon('t/editinline', $editingstr);
            }
            case self::PROCESSING: {
                if ($info == 'name') {
                    return $processingstr;
                }
                return $OUTPUT->pix_icon('t/process', $processingstr);
            }
            case self::PACKING: {
                if ($info == 'name') {
                    return $packingstr;
                }
                return $OUTPUT->pix_icon('t/save', $packingstr);
            }
            case self::AVAILABLE: {
                if ($info == 'name') {
                    return $availablestr;
                }
                return $OUTPUT->pix_icon('t/online', $availablestr);
            }
            case self::REFERENCE: {
                if ($info == 'name') {
                    return $referencestr;
                }
                return $OUTPUT->pix_icon('t/online', $referencestr);
            }
            case self::UNAVAILABLE: {
                if ($info == 'name') {
                    return $unavailablestr;
                }
                return $OUTPUT->pix_icon('t/stop', $unavailablestr);
            }
        }
    }

    /**
     * Get supported languages area
     * @return array of langcodes => locallized lang name.
     */
    public static function get_supported_areas() {
        $langs = [];
        $str = get_string_manager();

        foreach (self::$SUPPORTEDAREAS as $langcode) {
            $langs[$langcode] = $str->get_lang_name($langcode);
        }

        return $langs;
    }

    /**
     * Get areas NOT having a processtask scheduled.
     */
    public static function get_processable_areas() {
        global $DB;

        $str = get_string_manager();

        $sql = "
            SELECT DISTINCT
                a.id as areaid,
                a.lang,
                t.id
            FROM
                {app_mintl_area} a
            LEFT JOIN
                {app_mintl_process_task} t
            ON
                a.id = t.areaid
            WHERE
                t.id IS NULL
            ORDER BY
                a.lang
        ";

        $processables = $DB->get_records_sql($sql);
        $processablearr = [];
        foreach ($processables as $pl) {
            $processablearr[$pl->lang] = $str->get_lang_name($pl->lang);
        }
        return $processablearr;
    }

    public function get_ratios() {

        $ratios = new StdClass();

        if ($this->stringscount == 0) {
            $ratios->s = '0%';
            $ratios->a = '0%';
            $ratios->c = '0%';
            $ratios->m = '100%';
        } else {
            $ratios->s = sprintf('%d', round($this->sourcecount / $this->stringscount * 100)).'%';
            $ratios->a = sprintf('%d', round($this->iacount / $this->stringscount * 100)).'%';
            $ratios->c = sprintf('%d', round($this->contribcount / $this->stringscount * 100)).'%';
            $ratios->m = sprintf('%d', 100 - $ratios->s - $ratios->a - $ratios->c).'%';
        }

        $ratios->source = get_string('source', 'app_mintl', $ratios->s);
        $ratios->ai = get_string('ai', 'app_mintl', $ratios->a);
        $ratios->contrib  = get_string('contrib', 'app_mintl', $ratios->c);
        $ratios->missing = get_string('missing', 'app_mintl', $ratios->m);

        return $ratios;
    }

    public function get_context() {
        return $this->context;
    }

    public static function get_instances_menu($filter = [], $order = '', $namefield = 'lang', $chooseopt = 'choosedots') {
        $menu = self::_get_instances_menu('app_mintl_area', $filter, $order, $namefield, $chooseopt);
        $str = get_string_manager();
        foreach ($menu as $id => &$lang) {
            if ($id != 0) {
                $lang = $str->get_lang_name($lang);
            }
        }
        return $menu;
    }

}