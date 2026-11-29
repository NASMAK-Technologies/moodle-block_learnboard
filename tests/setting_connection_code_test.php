<?php
// This file is part of Moodle - https://moodle.org/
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
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace block_learnboard;

use block_learnboard\admin\setting_connection_code;

/**
 * The "Create a free workspace" link on the Connect page.
 *
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \block_learnboard\admin\setting_connection_code::signup_url
 */
final class setting_connection_code_test extends \basic_testcase {
    /**
     * The link names Moodle, tags the plugin as the source and returns to the connection code.
     */
    public function test_signup_url_names_moodle_and_the_plugin(): void {
        $url = setting_connection_code::signup_url(setting_connection_code::DEFAULT_APP);

        $this->assertStringStartsWith('https://learnboard.learnoow.com/signup?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->assertSame([
            'lms' => 'moodle',
            'utm_source' => 'moodle-plugin',
            'utm_medium' => 'plugin',
            'utm_content' => 'connect-step-1',
            'next' => '/admin/data-sources?from=moodle',
        ], $query);
    }
}
