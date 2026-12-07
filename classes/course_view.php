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
 * LearnBoard on a course page, with no block to add (1.1.29).
 *
 * @package    block_learnboard
 * @copyright  2026 NASMAK Technologies <info@nasmak.com.au>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace block_learnboard;

/**
 * What a person sees about a course: a panel at the top of the course page
 * and a "LearnBoard" item in the course's More menu, both chosen by the
 * person's role in that course.
 *
 * Course managers see the workspace's "Manager: course" dashboard, teachers
 * "Teacher: course", students My learning, each reading that course alone.
 * An administrator changes this under LearnBoard advanced settings, Course
 * pages. Themes such as Boost allow blocks only in the side drawer on a
 * course page; this needs no block and no theme setting.
 */
class course_view {
    /** The views a role may be given. */
    public const VIEWS = ['course-manager', 'course-teacher', 'team', 'mylearning', 'hide'];

    /** User preference: 1 when the person closed the course panel (1.1.30). */
    public const PANEL_CLOSED_PREF = 'block_learnboard_panel_closed';

    /** Role archetypes in the order they win: a manager who also teaches is a manager. */
    public const ARCHETYPES = ['manager', 'editingteacher', 'teacher', 'student'];

    /** What each archetype sees until an administrator changes it. */
    public const DEFAULTS = [
        'manager' => 'course-manager',
        'editingteacher' => 'course-teacher',
        'teacher' => 'course-teacher',
        'student' => 'mylearning',
    ];

    /**
     * The view for this person in this course, or 'hide'.
     *
     * The person's own roles in the course decide, including those given at
     * category or site level; a site administrator counts as a manager.
     *
     * @param \context_course $context
     * @param int|null $userid defaults to the current user
     * @return string one of VIEWS
     */
    public static function view_for(\context_course $context, ?int $userid = null): string {
        global $USER, $DB;

        $userid = $userid ?? (int) $USER->id;
        if (is_siteadmin($userid)) {
            return self::setting_for('manager');
        }

        $archetypes = [];
        foreach (get_user_roles($context, $userid, true) as $ra) {
            $archetype = (string) $DB->get_field('role', 'archetype', ['id' => $ra->roleid]);
            if ($archetype !== '') {
                $archetypes[$archetype] = true;
            }
        }
        foreach (self::ARCHETYPES as $archetype) {
            if (isset($archetypes[$archetype])) {
                return self::setting_for($archetype);
            }
        }

        return 'hide';
    }

    /**
     * The administrator's choice for an archetype, or its default.
     *
     * @param string $archetype
     * @return string
     */
    public static function setting_for(string $archetype): string {
        $value = (string) get_config('block_learnboard', 'courseview_' . $archetype);

        return in_array($value, self::VIEWS, true) ? $value : (self::DEFAULTS[$archetype] ?? 'hide');
    }

    /**
     * The choices offered in the settings for each archetype.
     *
     * @return array<string, string>
     */
    public static function view_options(): array {
        $options = [];
        foreach (self::VIEWS as $view) {
            $options[$view] = get_string('courseview_' . str_replace('-', '', $view), 'block_learnboard');
        }

        return $options;
    }

    /**
     * Whether the panel shows at the top of course pages.
     *
     * @return bool
     */
    public static function panel_enabled(): bool {
        return (string) get_config('block_learnboard', 'coursepanel') !== '0';
    }

    /**
     * Whether "LearnBoard" is added to each course's More menu.
     *
     * @return bool
     */
    public static function nav_enabled(): bool {
        return (string) get_config('block_learnboard', 'coursenav') !== '0';
    }

    /**
     * Whether this person gets anything about this course at all.
     *
     * @param \stdClass $course
     * @return string|null the view, or null when there is nothing to show
     */
    public static function available(\stdClass $course): ?string {
        if ((int) $course->id === (int) SITEID || !isloggedin() || isguestuser()) {
            return null;
        }
        if (!client::is_configured()) {
            return null;
        }
        // An administrator logged in as somebody else is not that person.
        if (\core\session\manager::is_loggedinas()) {
            return null;
        }
        $context = \context_course::instance($course->id);
        if (!client::viewer_may_see($context)) {
            return null;
        }
        $view = self::view_for($context);
        // My team and My learning read as the person, so they need sign-in per person.
        if (in_array($view, ['team', 'mylearning'], true) && !ssouser::enabled()) {
            return null;
        }

        return $view === 'hide' ? null : $view;
    }

    /**
     * The address of the course's full LearnBoard page.
     *
     * @param int $courseid
     * @return \moodle_url
     */
    public static function page_url(int $courseid): \moodle_url {
        return new \moodle_url('/blocks/learnboard/course.php', ['id' => $courseid]);
    }

    /**
     * The panel at the top of a course page: a collapsible strip with the
     * headline figures and a way to the full page. The charts load only while
     * it is open.
     *
     * @param \stdClass $course
     * @return string HTML, empty when there is nothing to show
     */
    public static function panel(\stdClass $course): string {
        $view = self::available($course);
        if ($view === null) {
            return '';
        }

        return self::render($course, $view, true);
    }

    /**
     * The charts for a course, as a panel (preview) or the full page.
     *
     * @param \stdClass $course
     * @param string $view one of VIEWS except 'hide'
     * @param bool $preview the panel: headline figures only
     * @return string HTML
     */
    public static function render(\stdClass $course, string $view, bool $preview): string {
        $context = \context_course::instance($course->id);
        $tokendata = client::token_for_viewer($context);
        if ($tokendata === null) {
            return $preview ? '' : \html_writer::div(get_string('tokenfailed', 'block_learnboard'), 'alert alert-danger');
        }

        $elementid = 'learnboard-course-' . (int) $course->id . '-' . random_string(6);
        $config = [
            'elementId' => $elementid,
            'bundleUrl' => client::sdk_url('js'),
            'cssUrl' => client::sdk_url('css'),
            'apiBase' => client::apibase(),
            'token' => $tokendata['token'],
            'tokenExpiresAt' => $tokendata['expires_at'] ?? null,
            'tokenRefreshService' => [
                'url' => (new \moodle_url('/lib/ajax/service.php', [
                    'sesskey' => sesskey(),
                    'info' => 'block_learnboard_get_token',
                ]))->out(false),
                'methodname' => 'block_learnboard_get_token',
                'args' => ['contextid' => (int) $context->id],
            ],
            'tenantSlug' => client::tenant(),
            'theme' => client::theme(),
            'locale' => current_language(),
            'dashboardId' => in_array($view, ['course-manager', 'course-teacher'], true) ? $view : null,
            'view' => $view === 'team' ? 'team' : ($view === 'mylearning' ? 'my-learning' : null),
            'courseId' => (int) $course->id,
            'courseName' => strip_tags(format_string($course->fullname, true, ['context' => $context, 'escape' => false])),
            // Links to LearnBoard sign the person in on the way (1.1.29).
            'ssoUrl' => ssouser::enabled() ? (new \moodle_url('/blocks/learnboard/sso.php'))->out(false) : null,
            'preview' => $preview,
            'panel' => $preview,
            'panelClosed' => $preview && (bool) get_user_preferences(self::PANEL_CLOSED_PREF, false),
            'failText' => get_string('loadfailed', 'block_learnboard'),
        ];

        $host = \html_writer::div('', 'learnboard-embed-host', [
            'id' => $elementid,
            'style' => $preview ? 'min-height:140px;width:100%;' : 'min-height:640px;width:100%;',
        ]);

        if (!$preview) {
            return $host . embed_script::render($config);
        }

        $title = \html_writer::span(get_string('coursepanel_title', 'block_learnboard'), 'learnboard-course-panel-title');
        $open = \html_writer::link(
            self::page_url((int) $course->id),
            get_string('coursepanel_open', 'block_learnboard'),
            ['class' => 'learnboard-course-panel-open']
        );
        $summary = \html_writer::tag('summary', $title . $open, ['class' => 'learnboard-course-panel-summary']);
        $panel = \html_writer::tag('details', $summary . \html_writer::div($host, 'learnboard-course-panel-body'), [
            'class' => 'learnboard-course-panel',
            'id' => $elementid . '-panel',
            'data-learnboard-panel' => '1',
        ]);

        return $panel . embed_script::render($config);
    }
}
