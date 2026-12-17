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
 * Upgrade steps.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Upgrade the plugin.
 *
 * @param int $oldversion the version we are upgrading from
 * @return bool
 */
function xmldb_availability_credit_upgrade($oldversion) {
    global $CFG, $DB;
    require_once($CFG->dirroot . '/availability/condition/credit/db/upgradelib.php');

    $dbman = $DB->get_manager();

    if ($oldversion < 2026121701) {
        // Section payments get their own field, so that contextid is always a context (see upgradelib.php).
        $table = new xmldb_table('availability_credit_tnx');
        $field = new xmldb_field('sectionid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'contextid');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        availability_credit_upgrade_split_sections();

        $index = new xmldb_index('usercontextsection', XMLDB_INDEX_UNIQUE, ['userid', 'contextid', 'sectionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        $index = new xmldb_index('sectionid', XMLDB_INDEX_NOTUNIQUE, ['sectionid']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }

        upgrade_plugin_savepoint(true, 2026121701, 'availability', 'credit');
    }

    return true;
}
