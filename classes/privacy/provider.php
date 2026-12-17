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

namespace availability_credit\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider: the payments users made with their credits.
 *
 * A payment for an activity is stored in the module context, a payment for a section in the course context.
 * The credit balance itself is a user profile field, covered by core_user.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the stored data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('availability_credit_tnx', [
            'userid' => 'privacy:metadata:availability_credit_tnx:userid',
            'contextid' => 'privacy:metadata:availability_credit_tnx:contextid',
            'sectionid' => 'privacy:metadata:availability_credit_tnx:sectionid',
            'timeupdated' => 'privacy:metadata:availability_credit_tnx:timeupdated',
        ], 'privacy:metadata:availability_credit_tnx');
        $collection->add_subsystem_link('core_user', [], 'privacy:metadata:core_user');
        return $collection;
    }

    /**
     * Contexts with payments of the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT ctx.id
               FROM {context} ctx
               JOIN {availability_credit_tnx} t ON t.contextid = ctx.id
              WHERE t.userid = :userid",
            ['userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Users with payments in the context.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist) {
        $userlist->add_from_sql(
            'userid',
            "SELECT userid FROM {availability_credit_tnx} WHERE contextid = :contextid",
            ['contextid' => $userlist->get_context()->id]
        );
    }

    /**
     * Export the user's payments.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/course/lib.php');

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            $records = $DB->get_records(
                'availability_credit_tnx',
                ['userid' => $userid, 'contextid' => $context->id],
                'timeupdated ASC, id ASC'
            );
            if (!$records) {
                continue;
            }
            $payments = [];
            foreach ($records as $record) {
                $payment = ['timepaid' => transform::datetime($record->timeupdated)];
                if ($record->sectionid) {
                    $section = $DB->get_record('course_sections', ['id' => $record->sectionid]);
                    $payment['section'] = $section ? get_section_name($section->course, $section) : $record->sectionid;
                }
                $payments[] = (object) $payment;
            }
            writer::with_context($context)->export_data(
                [get_string('privacy:path', 'availability_credit')],
                (object) ['payments' => $payments]
            );
        }
    }

    /**
     * Delete all payments in the context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        global $DB;
        $DB->delete_records('availability_credit_tnx', ['contextid' => $context->id]);
    }

    /**
     * Delete the user's payments in the contexts.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        global $DB;

        $contextids = $contextlist->get_contextids();
        if (!$contextids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED);
        $params['userid'] = $contextlist->get_user()->id;
        $DB->delete_records_select('availability_credit_tnx', "userid = :userid AND contextid $insql", $params);
    }

    /**
     * Delete the payments of the users in the context.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        global $DB;

        $userids = $userlist->get_userids();
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $params['contextid'] = $userlist->get_context()->id;
        $DB->delete_records_select('availability_credit_tnx', "contextid = :contextid AND userid $insql", $params);
    }
}
