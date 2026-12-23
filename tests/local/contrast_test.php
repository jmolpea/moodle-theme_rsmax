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
 * Tests of the colours of the settings that go one on the other.
 *
 * @package    theme_rsmax
 * @copyright  2026 Pluginia
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(contrast::class)]
final class contrast_test extends \advanced_testcase {
    /**
     * Loads the library of the theme, where the default colours are.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        require_once($CFG->dirroot . '/theme/rsmax/lib.php');
        parent::setUpBeforeClass();
    }

    /**
     * A colour is given with six digits, and what is not a colour is left out.
     */
    public function test_colour(): void {
        $settings = (object) ['short' => '#0AF', 'alpha' => '#11223344', 'word' => 'red', 'empty' => ''];
        $this->assertSame('#00aaff', contrast::colour($settings, 'short', '#ffffff'));
        $this->assertSame('#112233', contrast::colour($settings, 'alpha', '#ffffff'));
        $this->assertSame('#ffffff', contrast::colour($settings, 'word', '#ffffff'));
        $this->assertSame('#ffffff', contrast::colour($settings, 'empty', '#ffffff'));
        $this->assertSame('#ffffff', contrast::colour($settings, 'missing', '#ffffff'));
    }

    /**
     * The contrast is the one WCAG defines, in any order.
     */
    public function test_ratio(): void {
        $this->assertEqualsWithDelta(21, contrast::ratio('#000000', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(1, contrast::ratio('#123456', '#123456'), 0.01);
        $this->assertEqualsWithDelta(4.54, contrast::ratio('#767676', '#ffffff'), 0.01);
        $this->assertEqualsWithDelta(4.54, contrast::ratio('#ffffff', '#767676'), 0.01);
    }

    /**
     * The menu takes the text that reads on its colour, whether it comes from its style or is its own.
     */
    public function test_navbar(): void {
        $ink = '#2b2624';
        $white = fn(array $settings): bool => contrast::wants_white(contrast::navbar_background((object) $settings), $ink);
        $this->assertFalse($white([]));
        $this->assertTrue($white(['navbarstyle' => 'dark']));
        // The light blue of the theme needs dark text; a deep brand colour, white.
        $this->assertFalse($white(['navbarstyle' => 'brand']));
        $this->assertTrue($white(['navbarstyle' => 'brand', 'brandcolor' => '#0f766e']));
        $this->assertTrue($white(['navbarbgcolor' => '#1e3a8a']));
        $this->assertFalse($white(['navbarstyle' => 'dark', 'navbarbgcolor' => '#fff3d6']));
    }

    /**
     * Only a text whose colour somebody chose, and that is hard to read, is a problem.
     */
    public function test_problems(): void {
        $this->assertSame([], contrast::problems(new \stdClass()));
        $this->assertSame([], contrast::problems((object) ['textcolor' => '#333333', 'navbartextcolor' => '#1e3a8a']));
        $problems = contrast::problems((object) [
            'textcolor' => '#cccccc',
            'navbarstyle' => 'dark',
            'navbartextcolor' => '#333333',
            'buttontext' => 'light',
        ]);
        $this->assertSame(['textcolor', 'navbartextcolor', 'buttontext'], array_column($problems, 'setting'));
        $this->assertLessThan(contrast::MINIMUM, max(array_column($problems, 'ratio')));
    }

    /**
     * No ready-made palette brings a text that is hard to read.
     */
    public function test_palettes_are_readable(): void {
        foreach (THEME_RSMAX_PALETTES as $name => $values) {
            $this->assertSame([], contrast::problems((object) $values), $name);
        }
    }

    /**
     * Every colour of the settings has a name and a description, and is on a page of the settings.
     */
    public function test_colours_are_described(): void {
        $settings = file_get_contents(__DIR__ . '/../../settings.php');
        foreach (THEME_RSMAX_COLOURS as $key => $spec) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'theme_rsmax'), $key);
            $this->assertTrue(get_string_manager()->string_exists($key . '_desc', 'theme_rsmax'), $key);
            $this->assertStringContainsString("\$addcolours(\$page, '{$spec['page']}')", $settings, $key);
        }
    }
}
