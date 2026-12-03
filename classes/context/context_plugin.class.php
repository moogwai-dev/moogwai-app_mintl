<?php
// This file is part of Moogwai - private project

namespace app_mintl\context;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use moogwai_url;
use moogwai_backoffice\exceptions\CodingException;
use moogwai_backoffice\core\context\context;
use moogwai_backoffice\core\context\context_custom;
use moogwai_backoffice\core\context\context_helper;

/**
 * User context class
 *
 * @package   app_mintl
 */
class context_plugin extends context_custom {

    /** @var string Component defining the level. */
    const COMPONENT = 'app_mintl';

    /** @var string Level name in the component's db/context.php. */
    const LEVELNAME = 'plugin';

    /**
     * Returns human readable context level name.
     *
     * @static
     * @return string the human readable context level name.
     */
    public static function get_level_name() {
        return get_string('plugin', 'app_mintl');
    }

    /**
     * Returns human readable context identifier.
     *
     * @param boolean $withprefix whether to prefix the name of the context with User
     * @param boolean $short does not apply to user context
     * @param boolean $escape does not apply to user context
     * @return string the human readable context name.
     */
    public function get_context_name($withprefix = true, $short = false, $escape = true) {
        global $DB;

        $name = '';
        if ($store = $DB->get_record('app_mintl_component', ['id' => $this->_instanceid])) {
            if ($withprefix){
                $name = get_string('plugin', 'app_mintl').': ';
            }
            $name .= $store->name;
        }
        return $name;
    }

    /**
     * Returns the most relevant URL for this context.
     *
     * @return moogwai_url
     */
    public function get_view_base_url() {

        $url = new moogwai_url('/app/mintl/plugin/index.php');
        return $url->out().'?id=';
    }

    /**
     * Returns the most relevant URL for this context.
     *
     * @return moogwai_url
     */
    public function get_url() {

        $url = new moogwai_url('/app/mintl/plugin/index.php', ['id' => $this->_instanceid]);
        return $url;
    }

    /**
     * Returns array of relevant context capability records.
     *
     * @param string $sort
     * @return array
     */
    public function get_capabilities(string $sort = self::DEFAULT_CAPABILITY_SORT) {
        global $DB;

        $extracaps = ['app/mintl:managestrings'];
        list($extra, $params) = $DB->get_in_or_equal($extracaps, SQL_PARAMS_NAMED, 'cap');

        return $DB->get_records_select('capabilities', "contextlevel = :level OR name {$extra}",
            $params + ['level' => $this->localcontextlevel->contextlevel], $sort);
    }

}
