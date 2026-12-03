<?php

namespace app_mintl\output;

use stdClass;
use moogwai_url;
use moogwai_backoffice\core\output\plugin_renderer_base;
use app_mintl\ProcessQueue;
use moogwai_backoffice\utilities\tabtree;
use moogwai_backoffice\utilities\tabobject;
use moogwai_backoffice\core\context\context_app;

class renderer extends plugin_renderer_base {

    /**
     * Renders langpack summary, with a link for
     * manually download a langpack.
     */
    public function langpacks() {
        $template = new StdClass();
        
        return $this->output->render_from_template('app_mintl/langpacks', $template);
    }

    /**
     * Renders an UI for allowing users to review plugin translations
     */
    public function plugin_review() {
        $template = new StdClass();
        
        return $this->output->render_from_template('app_mintl/pluginreview', $template);
    }

    /**
     * Renders an UI that monitors actual active tasks.
     */
    public function running_tasks() {
        $template = new StdClass();
        
        return $this->output->render_from_template('app_mintl/pluginreview', $template);
    }

    /**
     * Renderer implicit callback for Renderable ProcessQueue
     */
    public function render_ProcessQueue(ProcessQueue $processqueue) {
        $template = $processqueue->export_for_template($this);
        return $this->render_from_template('app_mintl/process_queue', $template);
    }

    public function main_tabs() {
        global $ME;

        $tabs = [];
        $link = new moogwai_url('/app/mintl/index.php');
        $tabs[] = new tabobject(0, $link, get_string('index', 'app_mintl'));
        $link = new moogwai_url('/app/mintl/langpacks.php');
        $tabs[] = new tabobject(1, $link, get_string('langpacks', 'app_mintl'));
        $link = new moogwai_url('/app/mintl/processqueue.php');
        $tabs[] = new tabobject(2, $link, get_string('processes', 'app_mintl'));
        $link = new moogwai_url('/app/mintl/contribs.php');
        $tabs[] = new tabobject(3, $link, get_string('contribs', 'app_mintl'));

        $context = context_app::instance('mintl');
        if (!isloggedin() || !has_capability('app/mintl:managestrings', $context)) {
            $inactives = [3];
        }

        preg_match('/(\\w+\\).php/', $ME, $matches);
        switch ($matches[1]) {
            case 'index': {
                $selected = [0];
                break;
            }
            case 'langpacks': {
                $selected = [1];
                break;
            }
            case 'processqueue': {
                $selected = [2];
                break;
            }
            case 'contribs': {
                $selected = [3];
                break;
            }
        }

        $tabtree = new tabtree($tabs, $selected, $inactives);

        return $this->output->render($tabtree);
    }
}