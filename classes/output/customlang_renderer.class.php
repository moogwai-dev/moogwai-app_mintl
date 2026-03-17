<?php
// This file is part of Moogwai - private project

/**
 * Renderer class for tool customlang
 *
 * @package     tool_customlang
 * @category    output
 */

namespace app_mintl\output;

defined('MOOGWAI_INTERNAL') || die();

use moogwai_backoffice\core\output\plugin_renderer_base;
use tool_customlang\translator as customlang_translator;

/**
 * Renderer for the customlang tool.
 */
class customlang_renderer extends plugin_renderer_base {

    /**
     * Defer to template.
     *
     * @param tool_customlang_translator $translator
     * @return string Html for the translator
     */
    protected function render_translator(customlang_translator $translator) {
        $renderabletranslator = new translator($translator);
        $templatevars = $renderabletranslator->export_for_template($this);
        return $this->render_from_template('tool_customlang/translator', $templatevars);
    }

    /**
     * Defer to template.
     *
     * @param tool_customlang_menu $menu
     * @return string html the customlang menu buttons
     */
    protected function render_menu(menu $menu) {
        $output = $this->box_start('customlang_menu row');
        foreach ($menu->get_items() as $item) {
            $button = $this->single_button($item->url, $item->title, $item->method);
            $output .= $this->box($button, 'menu ml-3');
        }
        $output .= $this->box_end();
        return $output;
    }
}
