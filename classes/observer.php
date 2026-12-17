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

namespace availability_credit;

/**
 * Removes payments when what they were for, or the user, is deleted.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * An activity was deleted.
     *
     * @param \core\event\course_module_deleted $event
     * @return void
     */
    public static function course_module_deleted(\core\event\course_module_deleted $event): void {
        global $DB;
        $DB->delete_records('availability_credit_tnx', ['contextid' => $event->contextid, 'sectionid' => 0]);
    }

    /**
     * A section was deleted.
     *
     * @param \core\event\course_section_deleted $event
     * @return void
     */
    public static function course_section_deleted(\core\event\course_section_deleted $event): void {
        global $DB;
        $DB->delete_records('availability_credit_tnx', ['sectionid' => $event->objectid]);
    }

    /**
     * A course was deleted: remove the payments whose context no longer exists.
     *
     * @param \core\event\course_deleted $event
     * @return void
     */
    public static function course_deleted(\core\event\course_deleted $event): void {
        global $DB;
        $DB->delete_records('availability_credit_tnx', ['contextid' => $event->contextid]);
        $DB->delete_records_select(
            'availability_credit_tnx',
            'NOT EXISTS (SELECT 1 FROM {context} ctx WHERE ctx.id = {availability_credit_tnx}.contextid)'
        );
    }

    /**
     * A user was deleted.
     *
     * @param \core\event\user_deleted $event
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;
        $DB->delete_records('availability_credit_tnx', ['userid' => $event->objectid]);
    }
}
