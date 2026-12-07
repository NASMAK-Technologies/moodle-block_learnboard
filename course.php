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
 * A course's full LearnBoard page, from the course's More menu (1.1.29).
 *
 * Shows the view the person's role in the course is given (course_view):
 * the course manager or teacher dashboard, or the student's own progress,
 * every chart reading this course alone.
 *
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
require_login($course);

$context = context_course::instance($course->id);
$url = \block_learnboard\course_view::page_url((int) $course->id);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_pagelayout('incourse');
$PAGE->set_title(get_string('coursepage_title', 'block_learnboard', format_string($course->shortname, true, ['context' => $context])));
$PAGE->set_heading(format_string($course->fullname, true, ['context' => $context]));
navigation_node::override_active_url($url);

$view = \block_learnboard\course_view::available($course);

echo $OUTPUT->header();

if ($view === null) {
    echo html_writer::div(get_string('coursepage_none', 'block_learnboard'), 'alert alert-info');
    echo $OUTPUT->footer();
    exit;
}

echo \block_learnboard\course_view::render($course, $view, false);

echo $OUTPUT->footer();
