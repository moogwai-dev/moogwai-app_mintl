<?php
// This file is part of Moogwai - private project

namespace app_mintl\steps;
use app_mintl\ProcessTask;
use app_mintl\Area;
use app_mintl\placeholder_guard;
use moogwai_backoffice\utilities\progress_bar;
use moogwai_backoffice\exceptions\MoogwaiException;

/**
 * checkout write all component strings to temp files before.
 * packaging the langback.
 */
class checkout_step extends step_base {

    const PACKTABLE = 'app_mintl_component_string';

    public function __construct(ProcessTask $task) {
        parent::__construct($task);

        $this->set_progressbar(true);
    }

    public function process() {
        global $DB, $CFG;

        if ($this->has_progressbar()) {
            $this->progressbar->create();
        }

        $this->task->get_area()->set_status(Area::PACKING);

        $components = $DB->get_records('app_mintl_component', ['variant' => $this->task->get_variant() ?? '']);

        $sql = "
            SELECT
                COUNT(*)
            FROM
                {app_mintl_component_string} cs,
                {app_mintl_component} c
            WHERE
                cs.componentid = c.id AND
                cs.lang = ? AND
                c.variant = ?
        ";
        $params = [
            $this->task->get_langcode(),
            $this->task->get_variant() ?? '',
        ];
        $allstrings = $DB->count_records_sql($sql, $params);

        $checkoutdir = $this->task->get_queue()->get_checkout_base().'/'.$this->task->get_langcode();

        if ($CFG->allow_external_locations) {
            if (!preg_match('#^'.$CFG->dataroot.'#', $checkoutdir)) {
                throw new MoogwaiException("Checkout dir not correctly positionned. ");
            }
        }

        if (!is_dir($checkoutdir)) {
            mkdir($checkoutdir, 0777);
        }

        $counter = 0;
        foreach ($components as $component) {
            $componentfilestr = <<<EOF
<?php
// this is part of Moogwai - Private project

EOF;
            // Reference strings are used to repair the embedded variables that were altered.
            $refs = $DB->get_records_menu('app_mintl_ref_string', ['componentid' => $component->id], '', 'stringid, original');
            $rs = $DB->get_recordset(self::PACKTABLE, ['componentid' => $component->id, 'lang' => $this->task->get_langcode()], 'stringid');
            if ($rs->valid()) {
                foreach ($rs as $string) {
                    $value = $string->master;
                    if (isset($refs[$string->stringid])) {
                        $value = placeholder_guard::repair($refs[$string->stringid], $value);
                    }
                    $componentfilestr .= "\$string['".$string->stringid."'] = '".addcslashes($value, "'\\")."';\n";
                    $counter++;
                }
            }
            $rs->close();
            $componentfilestr .= "\n";

            $componentname = $component->name;
            if (preg_match('/^core_(.*)$/', $component->name, $matches)) {
                $componentname = $matches[1];
            }

            $stringfile = $this->task->get_queue()->get_checkout_base().'/'.$this->task->get_langcode().'/'.$componentname.'.php';
            if ($FILE = fopen($stringfile, 'w')) {
                fputs($FILE, $componentfilestr);
                fclose($FILE);
            }

            $progress = $counter / $allstrings * 100;
            if ($this->has_progressbar()) {
                $this->progressbar->update_full($progress, get_string('checkouting', 'app_mintl'));
            }
            $this->processstep->set_progress($progress);
        }

        // Finally add some special files that are not mentionned in components.
        $specialfiles = ['langconfig.php', 'install.php'];
        foreach ($specialfiles as $file) {
            $sourcepath = $this->task->get_queue()->get_source_base().'/'.$this->task->get_langcode();
            $sourcefile = $sourcepath.'/'.$file;
            $destpath = $this->task->get_queue()->get_checkout_base().'/'.$this->task->get_langcode();
            $destfile = $destpath.'/'.$file;

            // Transcode From Moodle to Moogwai
            $source = file_get_contents($sourcefile);
            $source = preg_replace('/moodle/', 'moogwai', $source);
            $source = preg_replace('/Moodle/', 'Moogwai', $source);
            $source = preg_replace('/MOODLE/', 'MOOGWAI', $source);
            $source = preg_replace('#https:\\/\\/moogwai.org\\/#', 'private project', $source);
            $source = preg_replace('#Moogwai is free.*?licenses\\/\\>#s', '', $source);
            $source = preg_replace('/^ \\* \\@category.*$/m', '', $source);
            $source = preg_replace('/^ \\* \\@license.*$/m', '', $source);
            $source = preg_replace('/^ \\* \\@copyright.*$/m', '', $source);

            if ($DEST = fopen($destfile, 'w')) {
                fputs($DEST, $source);
                fclose($DEST);
            }
        }
    }

    /**
     * Set or un set the progressbar.
     */
    public function set_progressbar($set = true) {
        static $htmlid;

        $htmlid++;

        if ($set) {
            $this->progressbar = new progress_bar('app_mintl_checkout_'.$htmlid, 500, false);
        }
    }

    /**
     * Do we have enabled our progressbar ?
     */
    public function has_progressbar() {
        if (defined('CLI_SCRIPT' && CLI_SCRIPT)) {
            return false;
        }
        return true;
    }

    public function can_replay() {
        return true;
    }

}
