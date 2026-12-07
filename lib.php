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

/**
 * Moodle callbacks for block_learnboard.
 *
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adds "LearnBoard" to a course's More menu for people who get a course view
 * there (1.1.29). It opens the course's full LearnBoard page.
 *
 * @param navigation_node $navigation the course administration node
 * @param stdClass $course
 * @param context $context
 */
function block_learnboard_extend_navigation_course($navigation, $course, $context) {
    if (!\block_learnboard\course_view::nav_enabled()) {
        return;
    }
    try {
        if (\block_learnboard\course_view::available($course) === null) {
            return;
        }
    } catch (\Throwable $e) {
        return;
    }
    $navigation->add(
        get_string('coursenav_item', 'block_learnboard'),
        \block_learnboard\course_view::page_url((int) $course->id),
        navigation_node::TYPE_SETTING,
        null,
        'block_learnboard_course',
        new pix_icon('i/report', '')
    );
}

/**
 * The course panel on Moodle 4.0 to 4.3, which have no output hooks. Moodle
 * 4.4 and later call hook_callbacks::before_footer() instead and skip this.
 *
 * @return string
 */
function block_learnboard_before_footer() {
    return \block_learnboard\hook_callbacks::course_panel_html();
}

/**
 * Connect to LearnBoard after the install, and the reminder, on Moodle 4.0 to
 * 4.3. Moodle 4.4 and later call hook_callbacks::before_http_headers() instead.
 */
function block_learnboard_before_http_headers() {
    \block_learnboard\hook_callbacks::connect_prompt();
}

/**
 * The user preferences this plugin keeps (1.1.30): whether the person closed
 * the course panel. The panel saves it through
 * core_user_update_user_preferences, for the signed-in person only.
 *
 * @return array
 */
function block_learnboard_user_preferences() {
    return [
        \block_learnboard\course_view::PANEL_CLOSED_PREF => [
            'type' => PARAM_BOOL,
            'null' => NULL_NOT_ALLOWED,
            'default' => false,
            'permissioncallback' => [core_user::class, 'is_current_user'],
        ],
    ];
}
