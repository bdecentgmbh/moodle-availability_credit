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
 * Upgrade helpers.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Move section payments to the new sectionid field.
 *
 * Up to 1.0, availability_credit_tnx.contextid held the module context id for an activity, but the section id
 * for a section, so the two could not be told apart. Now contextid is always a context (the course context for
 * a section) and sectionid names the section (0 for an activity). A row counts as a section payment when the
 * section with that id has a credit restriction and the context with that id is not a restricted activity. If
 * both are restricted, the payment is kept for both. Rows of deleted activities and sections are removed, and
 * repeated payments for the same item (possible before 1.1) are merged into the first one.
 *
 * Call it after adding the sectionid field and before adding the unique index.
 *
 * @return void
 */
function availability_credit_upgrade_split_sections(): void {
    global $DB;

    $hascredit = function (?string $availability): bool {
        return $availability !== null && strpos($availability, '"credit"') !== false;
    };

    $rows = $DB->get_records('availability_credit_tnx', ['sectionid' => 0], 'id ASC');
    foreach ($rows as $row) {
        $id = $row->contextid;

        $cmavailability = $DB->get_field_sql(
            "SELECT cm.availability
               FROM {context} ctx
               JOIN {course_modules} cm ON cm.id = ctx.instanceid
              WHERE ctx.id = :id AND ctx.contextlevel = :level",
            ['id' => $id, 'level' => CONTEXT_MODULE]
        );
        $ismodule = $cmavailability !== false;

        $section = $DB->get_record('course_sections', ['id' => $id], 'id, course, availability');
        $coursecontextid = $section ? $DB->get_field('context', 'id', [
            'contextlevel' => CONTEXT_COURSE,
            'instanceid' => $section->course,
        ]) : false;
        $issection = $section && $coursecontextid;

        $sectionrow = null;
        if ($issection) {
            $sectionrow = (object) [
                'userid' => $row->userid,
                'contextid' => $coursecontextid,
                'sectionid' => $section->id,
                'timeupdated' => $row->timeupdated,
            ];
        }

        if ($ismodule && $issection && $hascredit($cmavailability) && $hascredit($section->availability)) {
            $DB->insert_record('availability_credit_tnx', $sectionrow);
        } else if ($issection && $hascredit($section->availability)) {
            $sectionrow->id = $row->id;
            $DB->update_record('availability_credit_tnx', $sectionrow);
        } else if ($ismodule) {
            continue;
        } else if ($issection) {
            $sectionrow->id = $row->id;
            $DB->update_record('availability_credit_tnx', $sectionrow);
        } else {
            $DB->delete_records('availability_credit_tnx', ['id' => $row->id]);
        }
    }

    // Merge repeated payments for the same item.
    $duplicates = $DB->get_records_sql(
        "SELECT MIN(id) AS keepid, userid, contextid, sectionid
           FROM {availability_credit_tnx}
       GROUP BY userid, contextid, sectionid
         HAVING COUNT(1) > 1"
    );
    foreach ($duplicates as $duplicate) {
        $DB->delete_records_select(
            'availability_credit_tnx',
            'userid = :userid AND contextid = :contextid AND sectionid = :sectionid AND id <> :keepid',
            (array) $duplicate
        );
    }
}
