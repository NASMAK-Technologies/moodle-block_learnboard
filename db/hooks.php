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
 * Hook callbacks for block_learnboard.
 *
 * Read on Moodle 4.3 and later, where the hook system exists. Earlier
 * versions ignore this file, and the LearnBoard page is reached through a
 * custom menu item instead (see README).
 *
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\navigation\primary_extend::class,
        'callback' => [\block_learnboard\hook_callbacks::class, 'primary_extend'],
    ],
    [
        // The course panel (1.1.29). Moodle 4.4 and later; lib.php covers 4.0 to 4.3.
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\block_learnboard\hook_callbacks::class, 'before_footer'],
    ],
    [
        // Connect to LearnBoard after the install, and the reminder (1.1.31).
        // Moodle 4.4 and later; lib.php covers 4.0 to 4.3.
        'hook' => \core\hook\output\before_http_headers::class,
        'callback' => [\block_learnboard\hook_callbacks::class, 'before_http_headers'],
    ],
];
