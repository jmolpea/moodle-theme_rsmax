<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace theme_rsmax\local;

/**
 * Whether two colours of the settings can be read one on the other.
 *
 * @package    theme_rsmax
 * @copyright  2026 Pluginia
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class contrast {
    /** Contrast WCAG asks for between a text and its background. */
    const MINIMUM = 4.5;

    /**
     * The colour written in a setting, or another one when it is empty or is not a colour.
     *
     * @param \stdClass $settings Settings of the theme.
     * @param string $key Name of the setting.
     * @param string $fallback Colour to use instead.
     * @return string Hexadecimal colour of six digits.
     */
    public static function colour(\stdClass $settings, string $key, string $fallback): string {
        $value = strtolower(trim($settings->{$key} ?? ''));
        if (preg_match('/^#[0-9a-f]{3}$/', $value)) {
            return '#' . $value[1] . $value[1] . $value[2] . $value[2] . $value[3] . $value[3];
        }
        return preg_match('/^#[0-9a-f]{6}([0-9a-f]{2})?$/', $value) ? substr($value, 0, 7) : $fallback;
    }

    /**
     * Contrast between two colours, from 1 (the same) to 21 (black on white), as WCAG measures it.
     *
     * @param string $one Hexadecimal colour of six digits.
     * @param string $other Hexadecimal colour of six digits.
     * @return float
     */
    public static function ratio(string $one, string $other): float {
        $luminances = [];
        foreach ([$one, $other] as $colour) {
            $luminance = 0;
            foreach ([0.2126, 0.7152, 0.0722] as $index => $weight) {
                $channel = hexdec(substr($colour, 1 + $index * 2, 2)) / 255;
                $luminance += $weight * ($channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4);
            }
            $luminances[] = $luminance;
        }
        return (max($luminances) + 0.05) / (min($luminances) + 0.05);
    }

    /**
     * Whether white is the text to write on a colour.
     *
     * @param string $background Hexadecimal colour of six digits.
     * @param string $ink The dark text of the site.
     * @return bool
     */
    public static function wants_white(string $background, string $ink): bool {
        $white = self::ratio('#ffffff', $background);
        return $white >= self::MINIMUM || $white >= self::ratio($ink, $background);
    }

    /**
     * Background of the menu of the site.
     *
     * @param \stdClass $settings Settings of the theme.
     * @return string Hexadecimal colour of six digits.
     */
    public static function navbar_background(\stdClass $settings): string {
        $own = ['dark' => 'inkcolor', 'brand' => 'brandcolor'][$settings->navbarstyle ?? 'light'] ?? null;
        $style = $own ? self::colour($settings, $own, THEME_RSMAX_COLOURS[$own]['default']) : '#ffffff';
        return self::colour($settings, 'navbarbgcolor', $style);
    }

    /**
     * The texts whose colour somebody chose and that are hard to read on their background.
     *
     * Only what the settings force is looked at: what they leave empty, the theme already chooses so it reads.
     *
     * @param \stdClass $settings Settings of the theme.
     * @return array[] setting (name of the setting of the text) and ratio
     */
    public static function problems(\stdClass $settings): array {
        $default = fn(string $key): string => THEME_RSMAX_COLOURS[$key]['default'];
        $ink = self::colour($settings, 'inkcolor', $default('inkcolor'));
        $brand = self::colour($settings, 'brandcolor', $default('brandcolor'));
        $surface = self::colour($settings, 'surfacecolor', $default('surfacecolor'));
        $footer = ['light' => $surface, 'brand' => $brand][$settings->footerstyle ?? 'dark'] ?? $ink;
        $pairs = [
            'inkcolor' => $surface,
            'textcolor' => $surface,
            'headingcolor' => $surface,
            'linkcolor' => $surface,
            'navbartextcolor' => self::navbar_background($settings),
            'footertextcolor' => self::colour($settings, 'footerbgcolor', $footer),
        ];
        $texts = [];
        foreach ($pairs as $setting => $background) {
            $texts[$setting] = [self::colour($settings, $setting, ''), $background];
        }
        $forced = ['light' => '#ffffff', 'dark' => $ink][$settings->buttontext ?? 'auto'] ?? '';
        $texts['buttontext'] = [$forced, self::colour($settings, 'buttoncolor', $brand)];

        $problems = [];
        foreach ($texts as $setting => [$text, $background]) {
            if ($text !== '' && self::ratio($text, $background) < self::MINIMUM) {
                $problems[] = ['setting' => $setting, 'ratio' => self::ratio($text, $background)];
            }
        }
        return $problems;
    }
}
