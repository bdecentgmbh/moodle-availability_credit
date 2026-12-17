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

/**
 * Front-end class.
 *
 * @package availability_credit
 * @copyright 2021 bdecent gmbh <https://bdecent.de>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace availability_credit;

/**
 * Front-end class.
 *
 * @package availability_credit
 */
class frontend extends \core_availability\frontend {
    /**
     * Return list if string indexes used by javascript
     *
     * @return array
     */
    protected function get_javascript_strings() {
        return ['cost', 'error_cost', 'error_cost_must_number', 'field', 'fieldmissing'];
    }

    /**
     * The condition can always be added.
     *
     * @param \stdClass $course
     * @param \cm_info|null $cm
     * @param \section_info|null $section
     * @return bool
     */
    protected function allow_add($course, ?\cm_info $cm = null, ?\section_info $section = null) {
        return true;
    }

    /**
     * Gets additional parameters for the plugin's initInner function: the profile fields that can hold the credits.
     *
     * @param \stdClass $course Course object
     * @param \cm_info|null $cm Course-module currently being edited (null if none)
     * @param \section_info|null $section Section currently being edited (null if none)
     * @return array Array of parameters for the JavaScript function
     */
    protected function get_javascript_init_params($course, ?\cm_info $cm = null, ?\section_info $section = null) {
        global $CFG;
        require_once($CFG->dirroot . '/enrol/credit/lib.php');

        $fields = [];
        foreach (\enrol_credit_plugin::get_instance_field_options() as $id => $name) {
            $fields[] = ['id' => (int) $id, 'name' => $name];
        }
        return [$fields];
    }
}
