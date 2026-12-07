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
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_learnboard;

/**
 * Puts LearnBoard in Moodle's main menu.
 *
 * The connector plugin added its entry to the flat navigation drawer, which
 * Moodle removed in 4.0, so on every current site the entry was added to a
 * menu nobody sees. The primary navigation is where site-wide destinations
 * live now; themes that draw their own sidebar take their
 * items from the theme's settings instead, which the README covers.
 */
class hook_callbacks {
    /**
     * Add "LearnBoard" to the primary navigation for people who may open it.
     *
     * @param \core\hook\navigation\primary_extend $hook
     */
    public static function primary_extend(\core\hook\navigation\primary_extend $hook): void {
        if (!isloggedin() || isguestuser()) {
            return;
        }
        if ((string) get_config('block_learnboard', 'shownav') === '0') {
            return;
        }
        if (!client::is_configured()) {
            return;
        }
        // The page shows workspace analytics: the entry is shown only to people
        // who may be given a LearnBoard token at site level.
        if (!client::viewer_may_see(\context_system::instance())) {
            return;
        }

        $hook->get_primaryview()->add(
            get_string('fullpagenav', 'block_learnboard'),
            new \moodle_url('/blocks/learnboard/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'block_learnboard',
            new \pix_icon('i/report', '')
        );
    }

    /**
     * The LearnBoard panel at the top of a course page (1.1.29). Printed at
     * the foot of the page and moved to the top of the main content by its
     * own script, so it works in every theme, Boost included, with no block.
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    public static function before_footer(\core\hook\output\before_footer_html_generation $hook): void {
        $hook->add_html(self::course_panel_html());
    }

    /**
     * Before an admin page is drawn: send the administrator to Connect to
     * LearnBoard once after the install, then remind them on admin pages until
     * the site is connected (1.1.31).
     *
     * @param \core\hook\output\before_http_headers $hook
     */
    public static function before_http_headers(\core\hook\output\before_http_headers $hook): void {
        self::connect_prompt();
    }

    /**
     * Moodle ends an install on its general admin page, where nothing says
     * that LearnBoard still has to be connected (owner, 7 Dec 2026). The
     * first time that page is reached after installing, the administrator is
     * taken to Connect to LearnBoard instead; after that, every admin page
     * carries a one-line reminder with a link until the site is connected.
     * Site administrators only, never while logged in as somebody else.
     */
    public static function connect_prompt(): void {
        global $PAGE;

        if (during_initial_install() || CLI_SCRIPT || AJAX_SCRIPT) {
            return;
        }
        if (!isloggedin() || isguestuser() || !is_siteadmin() || \core\session\manager::is_loggedinas()) {
            return;
        }
        $pagetype = (string) $PAGE->pagetype;
        if (
            strpos($pagetype, 'admin-') !== 0
            || in_array($PAGE->pagelayout, ['redirect', 'embedded', 'popup', 'print', 'maintenance'], true)
        ) {
            return;
        }
        $pending = !empty(get_config('block_learnboard', 'connectpending'));
        if (client::is_configured() || $pagetype === 'admin-setting-block_learnboard_connect') {
            if ($pending) {
                unset_config('connectpending', 'block_learnboard');
            }

            return;
        }

        $url = new \moodle_url('/admin/settings.php', ['section' => 'block_learnboard_connect']);
        if ($pending && $pagetype === 'admin-index') {
            unset_config('connectpending', 'block_learnboard');
            redirect($url);
        }
        // Not on the page that lists settings new in an upgrade: the
        // administrator is in the middle of something there.
        if ($pagetype === 'admin-upgradesettings') {
            return;
        }
        \core\notification::warning(get_string('connectbanner', 'block_learnboard') . ' '
            . \html_writer::link($url, get_string('connectbanner_link', 'block_learnboard')));
    }

    /**
     * The panel for the page being drawn, or '' when it is not a course page.
     *
     * @return string
     */
    public static function course_panel_html(): string {
        global $PAGE;

        if (!course_view::panel_enabled() || during_initial_install()) {
            return '';
        }
        // The course's own main page only, not its activities or settings.
        if (strpos((string) $PAGE->pagetype, 'course-view-') !== 0) {
            return '';
        }
        // Not while the teacher is rearranging the course.
        if ($PAGE->user_is_editing()) {
            return '';
        }
        try {
            return course_view::panel($PAGE->course);
        } catch (\Throwable $e) {
            // A course page must never fail because of LearnBoard.
            debugging('LearnBoard course panel: ' . $e->getMessage(), DEBUG_DEVELOPER);

            return '';
        }
    }
}
