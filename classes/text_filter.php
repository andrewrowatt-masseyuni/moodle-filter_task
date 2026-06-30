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

namespace filter_task;

/**
 * Embed Task filter.
 *
 * Replaces tokens of the form {task:Task name} with the Task activity's
 * placeholder. All gating, capability and rendering logic lives in mod_task;
 * this filter only resolves the named Task in the current course and emits the
 * same placeholder the activity page uses, so the embed behaves identically.
 *
 * @package    filter_task
 * @copyright  2026 Andrew Rowatt <A.J.Rowatt@massey.ac.nz>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class text_filter extends \core_filters\text_filter {
    /** Pattern matching {task:Task name}. */
    const PATTERN = '/\{task:([^}]+)\}/i';

    /**
     * Replace {task:Name} tokens with the Task placeholder.
     *
     * @param string $text the HTML content to process
     * @param array $options filter options
     * @return string the processed content
     */
    public function filter($text, array $options = []) {
        global $OUTPUT;

        unset($options);

        if (!is_string($text) || stripos($text, '{task:') === false) {
            return $text;
        }
        if (!preg_match(self::PATTERN, $text)) {
            return $text;
        }

        $self = $this;
        return preg_replace_callback(self::PATTERN, function ($matches) use ($self, $OUTPUT) {
            $name = trim(str_replace('}', '', $matches[1]));
            $rendered = $self->render_task($name, $OUTPUT);
            return $rendered ?? $matches[0];
        }, $text);
    }

    /**
     * Render the placeholder for a named Task, or a notice / nothing when it
     * cannot be shown.
     *
     * @param string $name the Task name from the token
     * @param \renderer_base $output the page output renderer
     * @return string|null rendered HTML, empty string to remove the token, or
     *                     null to leave the original token text untouched
     */
    protected function render_task(string $name, \renderer_base $output): ?string {
        $courseid = $this->derive_courseid();
        if ($courseid <= 0) {
            return null;
        }

        $cm = $this->find_task_cm($courseid, $name);
        if (!$cm) {
            // Staff who can fix the content are told; everyone else sees nothing.
            if (has_capability('moodle/course:manageactivities', $this->context)) {
                return $output->render_from_template('filter_task/notfound', ['name' => s($name)]);
            }
            return '';
        }
        if (!$cm->uservisible) {
            return '';
        }

        $taskcontext = \context_module::instance($cm->id);
        return \mod_task\output\embed::placeholder($output, (int)$cm->id, (int)$taskcontext->id);
    }

    /**
     * Find a visible-to-the-course Task module by name within a course.
     *
     * @param int $courseid the course id
     * @param string $name the Task name to match (case-insensitive)
     * @return \cm_info|null
     */
    protected function find_task_cm(int $courseid, string $name): ?\cm_info {
        $modinfo = get_fast_modinfo($courseid);
        foreach ($modinfo->get_instances_of('task') as $cm) {
            if (\core_text::strtolower(trim($cm->name)) === \core_text::strtolower($name)) {
                return $cm;
            }
        }
        return null;
    }

    /**
     * Discover the course id for the filtered content.
     *
     * @return int the course id, or 0 when none can be determined
     */
    protected function derive_courseid(): int {
        global $PAGE;

        $coursectx = $this->context->get_course_context(false);
        if ($coursectx) {
            return (int)$coursectx->instanceid;
        }
        if (isset($PAGE) && is_object($PAGE) && isset($PAGE->course) && (int)$PAGE->course->id !== SITEID) {
            return (int)$PAGE->course->id;
        }
        return 0;
    }
}
