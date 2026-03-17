<?php
// This file is part of Moogwai - private project

namespace app_mintl\context;

defined('MOOGWAI_INTERNAL') || die();

use StdClass;
use moogwai_url;
use moogwai_backoffice\exceptions\CodingException;
use moogwai_backoffice\core\context\context;
use moogwai_backoffice\core\context\context_helper;

/**
 * User context class
 *
 * @package   app_mintl
 */
class context_plugin extends context {

    // Do not use 'contextlevel' as context uses it to access internal _contextlevel.
    protected $localcontextlevel;

    /**
     * Please use context_user::instance($userid) if you need the instance of context.
     * Alternatively if you know only the context id use context::instance_by_id($contextid)
     *
     * @param stdClass $record
     */
    protected function __construct(stdClass $record) {
        parent::__construct($record);

        $this->localcontextlevel = context_helper::get_context_level('app_mintl', 'plugin');

        if ($record->contextlevel != $this->localcontextlevel->contextlevel) {
            throw new CodingException('Invalid $record->contextlevel in context_user constructor.');
        }
    }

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

    /**
     * Returns user context instance.
     *
     * @static
     * @param int $storeid id from {user} table
     * @param int $strictness
     * @return context_user context instance
     */
    public static function instance($componentid, $strictness = MUST_EXIST) {
        global $DB;

        $contextlevel = context_helper::get_context_level('app_mintl', 'plugin');

        if ($context = context::cache_get($contextlevel->contextlevel, $componentid)) {
            return $context;
        }

        if (!$record = $DB->get_record('context', ['contextlevel' => $contextlevel->contextlevel, 'instanceid' => $componentid])) {
            if ($component = $DB->get_record('app_mintl_component', ['id' => $componentid, 'deleted' => 0], 'id', $strictness)) {
                $record = context::insert_context_record($contextlevel->contextlevel, $componentid, '/'.SYSCONTEXTID);
            }
        }

        if ($record) {
            $context = new context_plugin($record);
            context::cache_add($context);
            return $context;
        }

        return false;
    }

    /**
     * Create missing context instances at user context level
     * @static
     */
    protected static function create_level_instances() {
        global $DB;

        $contextlevel = context_helper::get_context_level('app_mintl', 'plugin');

        $sql = "
            SELECT
                ".$contextlevel->contextlevel.",
                c.id
            FROM
                {app_mintl_component} c
            WHERE
                c.deleted = 0 AND
                NOT EXISTS (
                    SELECT
                        'x'
                    FROM
                        {context} ctx
                    WHERE
                        c.id = ctx.instanceid AND
                        ctx.contextlevel = ".$contextlevel->contextlevel."
                )
        ";
        $contextdata = $DB->get_recordset_sql($sql);
        foreach ($contextdata as $context) {
            $parentcontext = $DB->get_record('context', ['contextlevel' => CONTEXT_APP_MINTL_AREA, 'instanceid' => $context->parentid]);
            context::insert_context_record($contextlevel->contextlevel, $context->id, $parentcontext->path);
        }
        $contextdata->close();
    }

    /**
     * Returns sql necessary for purging of stale context instances.
     *
     * @static
     * @return string cleanup SQL
     */
    public static function get_cleanup_sql() {

        $contextlevel = context_helper::get_context_level('app_mintl', 'plugin');

        $sql = "
            SELECT
                ctx.*
            FROM
                {context} ctx
            LEFT OUTER JOIN
                {app_mintl_component} c
            ON
                (ctx.instanceid = c.id AND
                c.deleted = 0)
            WHERE
                c.id IS NULL AND
                ctx.contextlevel = ".$contextlevel->contextlevel."
               ";

        return $sql;
    }

    /**
     * Rebuild context paths and depths at user context level.
     *
     * @static
     * @param bool $force
     */
    protected static function build_paths($force) {
        global $DB;

        $contextlevel = context_helper::get_context_level('app_mintl', 'plugin');

        // First update normal users.
        $path = $DB->sql_concat('?', 'id');
        $pathstart = '/' . SYSCONTEXTID . '/';
        $params = [$pathstart];

        if ($force) {
            $where = "depth <> 3 OR path IS NULL OR path <> ({$path})";
            $params[] = $pathstart;
        } else {
            $where = "depth = 0 OR path IS NULL";
        }

        $sql = "
            UPDATE
                {context}
            SET
                depth = 3,
                path = {$path}
            WHERE
                contextlevel = " . $contextlevel->contextlevel . " AND
                ($where)";
        $DB->execute($sql, $params);
    }
}
