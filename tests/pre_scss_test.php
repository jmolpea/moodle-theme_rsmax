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

namespace theme_rsmax;

/**
 * Tests for the SCSS variables the theme writes from its settings.
 *
 * @package    theme_rsmax
 * @copyright  2026 Pluginia
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversFunction('theme_rsmax_get_pre_scss')]
final class pre_scss_test extends \advanced_testcase {
    /**
     * Loads the library of the theme, where the variables are written.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/rsmax/lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * The variables written for some settings.
     *
     * @param array $settings Settings of the theme.
     * @return string
     */
    private static function pre_scss(array $settings): string {
        return theme_rsmax_get_pre_scss((object) ['settings' => (object) $settings]);
    }

    /**
     * What Bootstrap fills with a light brand colour carries the dark text of the site, not white.
     */
    public function test_text_on_a_light_brand_colour(): void {
        // The light blue of the theme, by default and chosen.
        $this->assertStringContainsString('$component-active-color: #2b2624;', self::pre_scss([]));
        $this->assertStringContainsString('$component-active-color: #2b2624;', self::pre_scss(['brandcolor' => '#00A8D6']));
        // The dark colour is the one of the site.
        $yellow = ['brandcolor' => '#ffd166', 'inkcolor' => '#172554'];
        $this->assertStringContainsString('$component-active-color: #172554;', self::pre_scss($yellow));
    }

    /**
     * A brand colour deep enough for white keeps Bootstrap's white: nothing is written.
     */
    public function test_text_on_a_deep_brand_colour(): void {
        foreach (THEME_RSMAX_PALETTES as $name => $palette) {
            if ($name != 'warm') {
                $this->assertStringNotContainsString('$component-active-color', self::pre_scss($palette), $name);
            }
        }
        // What is not a colour is not the brand colour: the default is.
        $this->assertStringContainsString('$component-active-color: #2b2624;', self::pre_scss(['brandcolor' => 'navy']));
    }
}
