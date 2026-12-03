<?php
// This file is part of Moogwai - private project

namespace app_mintl;

/**
 * Protects the embedded variables of language strings (f.e. {$a->name}) against the
 * transformations of the translation service (HTML entity encoding, translation of attribute names)
 * and repairs the strings that were already altered.
 *
 * @package   app_mintl
 */
class placeholder_guard {

    /** Strict form of an embedded variable, as found in reference strings. */
    const STRICT = '/\{\$[A-Za-z_]\w*(?:->\w+|\[\w+\])*\}/';

    /** Loose form, also matching altered variables ({$a-&gt;name}, {$a->nom d'utilisateur}). */
    const LOOSE = '/\{\$\s*([A-Za-z_]\w*)\s*((?:->|-&gt;|-&amp;gt;)[^{}]*)?\}/u';

    /**
     * Replaces the embedded variables by markers the translation service must not translate.
     * @param string $text the source text
     * @return array [protected text, list of the original variables]
     */
    public static function protect($text) {
        $list = [];
        $protected = preg_replace_callback(self::STRICT, function($m) use (&$list) {
            $list[] = $m[0];
            return '<span translate="no" class="mintl-ph">'.(count($list) - 1).'</span>';
        }, $text);

        return [$protected, $list];
    }

    /**
     * Puts the original variables back in place of the markers.
     * @param string $translated the translated text, with markers
     * @param array $list the list returned by protect()
     * @return string|null the restored text, or null when a variable was lost by the translation
     */
    public static function restore($translated, array $list) {
        if (empty($list)) {
            return $translated;
        }

        $pattern = '#<span[^>]*mintl-ph[^>]*>\s*(\d+)\s*</span>#i';
        $restored = preg_replace_callback($pattern, function($m) use ($list) {
            return $list[(int) $m[1]] ?? $m[0];
        }, $translated);

        // Check every variable is present, as many times as in the source.
        foreach (array_count_values($list) as $variable => $count) {
            if (substr_count($restored, $variable) < $count) {
                return null;
            }
        }
        return $restored;
    }

    /**
     * Repairs the variables of a string that may have been altered : entities are decoded
     * and variables with a translated attribute are replaced by the original ones.
     * @param string $original the reference (english) string
     * @param string $translated the string to repair
     * @return string
     */
    public static function repair($original, $translated) {
        if (!preg_match_all(self::STRICT, $original, $matches) || empty($matches[0])) {
            return $translated;
        }

        $remaining = $matches[0];

        // First pass : find which loose variables already match an original one.
        $found = [];
        preg_match_all(self::LOOSE, $translated, $loose, PREG_SET_ORDER);
        foreach ($loose as $ix => $m) {
            $normalized = self::normalize($m);
            $key = array_search($normalized, $remaining, true);
            if ($key !== false) {
                $found[$ix] = $normalized;
                unset($remaining[$key]);
            }
        }

        // Second pass : unmatched variables (translated attribute) take the unused original ones in order.
        $unmatched = array_diff(array_keys($loose), array_keys($found));
        if (count($unmatched) == count($remaining)) {
            $remaining = array_values($remaining);
            foreach (array_values($unmatched) as $i => $ix) {
                $found[$ix] = $remaining[$i];
            }
        } else {
            foreach ($unmatched as $ix) {
                $found[$ix] = self::normalize($loose[$ix]);
            }
        }

        $ix = -1;
        return preg_replace_callback(self::LOOSE, function($m) use (&$ix, $found) {
            $ix++;
            return $found[$ix] ?? $m[0];
        }, $translated);
    }

    /**
     * Decodes the entities and the spaces of a loose variable match.
     * @param array $m a LOOSE match
     * @return string
     */
    protected static function normalize(array $m) {
        $attr = $m[2] ?? '';
        $attr = str_replace(['-&amp;gt;', '-&gt;'], '->', $attr);
        $attr = preg_replace('/\s+/', '', $attr);
        return '{$'.$m[1].$attr.'}';
    }
}
