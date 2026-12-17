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
 * Credit condition.
 *
 * @package availability_credit
 * @copyright 2021 bdecent gmbh <https://bdecent.de>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace availability_credit;

use core_availability\info_section;
use core_availability\info_module;

/**
 * Credit condition.
 *
 * Users get access once they have paid the cost with their course credits (enrol_credit). A payment is a
 * record in availability_credit_tnx: for an activity, contextid is the module context and sectionid 0; for a
 * section, contextid is the course context and sectionid the section.
 *
 * @package availability_credit
 */
class condition extends \core_availability\condition {
    /**
     * The cost in credits.
     *
     * @var int
     */
    public $cost;

    /**
     * Profile field holding the credits, 0 for the site-wide field of enrol_credit.
     *
     * @var int
     */
    public $field = 0;

    /**
     * Constructor.
     *
     * @param \stdClass $structure Data structure from JSON decode
     */
    public function __construct($structure) {
        if (isset($structure->cost)) {
            $this->cost = (int) $structure->cost;
        }
        if (!empty($structure->field)) {
            $this->field = (int) $structure->field;
        }
    }

    /**
     * Returns info to be saved.
     *
     * @return \stdClass
     */
    public function save() {
        $result = (object) ['type' => 'credit'];
        if ($this->cost) {
            $result->cost = $this->cost;
        }
        if ($this->field) {
            $result->field = $this->field;
        }
        return $result;
    }

    /**
     * Returns a JSON object which corresponds to a condition of this type.
     *
     * Intended for unit testing, as normally the JSON values are constructed by JavaScript code.
     *
     * @param int $cost The cost in credits
     * @param int $field Profile field holding the credits, 0 for the site-wide field
     * @return \stdClass Object representing condition
     */
    public static function get_json($cost, $field = 0) {
        $result = (object) ['type' => 'credit', 'cost' => (int) $cost];
        if ($field) {
            $result->field = (int) $field;
        }
        return $result;
    }

    /**
     * Find the first credit condition in an availability tree, including nested restriction sets.
     *
     * @param \stdClass|null $tree decoded availability JSON
     * @return \stdClass|null the credit condition, null if there is none
     */
    public static function find_in_tree($tree): ?\stdClass {
        if (empty($tree->c) || !is_array($tree->c)) {
            return null;
        }
        foreach ($tree->c as $child) {
            if (isset($child->type)) {
                if ($child->type === 'credit') {
                    return $child;
                }
            } else if ($found = self::find_in_tree($child)) {
                return $found;
            }
        }
        return null;
    }

    /**
     * The availability_credit_tnx fields that identify a payment for the item the info is about.
     *
     * @param \core_availability\info $info
     * @return array|null ['contextid' => ..., 'sectionid' => ...], null if the item is not known
     */
    public static function get_item(\core_availability\info $info): ?array {
        if ($info instanceof info_section) {
            $section = $info->get_section();
            if (empty($section->id)) {
                return null;
            }
            return ['contextid' => (int) $info->get_context()->id, 'sectionid' => (int) $section->id];
        }
        if ($info instanceof info_module) {
            if (empty($info->get_course_module()->id)) {
                return null;
            }
            return ['contextid' => (int) $info->get_context()->id, 'sectionid' => 0];
        }
        return null;
    }

    /**
     * Pay for an activity or section with credits.
     *
     * Holding a per-user, per-item lock, the payment is checked, the credits deducted and the payment
     * recorded, so that a double submission charges only once and no access is granted without payment.
     *
     * @param int $userid
     * @param int $contextid module context of an activity, course context of a section
     * @param int $sectionid section, 0 for an activity
     * @param int $cost cost in credits
     * @param int $field profile field holding the credits, 0 for the site-wide field
     * @return bool true if the user has paid (now or before), false if the credits did not suffice
     */
    public static function pay(int $userid, int $contextid, int $sectionid, int $cost, int $field = 0): bool {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/enrol/credit/lib.php');

        if ($cost <= 0) {
            throw new \coding_exception('The cost of a credit restriction must be positive.');
        }

        $lockfactory = \core\lock\lock_config::get_lock_factory('availability_credit');
        if (!$lock = $lockfactory->get_lock("pay_{$userid}_{$contextid}_{$sectionid}", 10)) {
            return false;
        }
        try {
            $paid = ['userid' => $userid, 'contextid' => $contextid, 'sectionid' => $sectionid];
            if ($DB->record_exists('availability_credit_tnx', $paid)) {
                return true;
            }
            if (!\enrol_credit_plugin::deduct_credits($userid, $cost, $field)) {
                return false;
            }
            try {
                $DB->insert_record('availability_credit_tnx', $paid + ['timeupdated' => time()]);
            } catch (\Throwable $e) {
                // Do not keep the credits without granting access.
                \enrol_credit_plugin::add_credits($userid, $cost, $field);
                throw $e;
            }
            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * Returns true if the user can access the context, false otherwise
     *
     * @param bool $not Set true if we are inverting the condition
     * @param \core_availability\info $info Item we're checking
     * @param bool $grabthelot Performance hint
     * @param int $userid User ID to check availability for
     * @return bool True if available
     */
    public function is_available($not, \core_availability\info $info, $grabthelot, $userid) {
        global $DB;

        $allow = false;
        if ($item = self::get_item($info)) {
            $allow = $DB->record_exists('availability_credit_tnx', $item + ['userid' => $userid]);
        }

        if ($not) {
            $allow = !$allow;
        }

        return $allow;
    }

    /**
     * Shows the description of the condition.
     *
     * @param bool $full Set true if this is the 'full information' view
     * @param bool $not  True if NOT is in force
     * @param \core_availability\info $info Information about the availability condition and module context
     * @return string    The string about the condition and it's status
     */
    public function get_description($full, $not, \core_availability\info $info) {
        if ($not) {
            return get_string('notdescription', 'availability_credit');
        }

        $id = 0;
        if ($info instanceof info_section) {
            $id = $info->get_section()->id;
        } else if ($info instanceof info_module) {
            $id = $info->get_course_module()->id;
        }
        if (!$id) {
            return get_string('title', 'availability_credit');
        }
        $url = new \moodle_url('/availability/condition/credit/view.php', [
            'id' => $id,
            'contextid' => $info->get_context()->id,
        ]);
        return get_string('eitherdescription', 'availability_credit', $url->out());
    }

    /**
     * Keep the profile field only when restoring on the same site, where the field ids are the same.
     *
     * @param string $restoreid
     * @param int $courseid
     * @param \base_logger $logger
     * @param string $name
     * @return bool true if the condition was changed
     */
    public function update_after_restore($restoreid, $courseid, \base_logger $logger, $name) {
        if ($this->field && !\core_availability\info::get_restore_task($restoreid)->is_samesite()) {
            $this->field = 0;
            return true;
        }
        return false;
    }

    /**
     * Returns a string to debug
     *
     * @return string
     */
    protected function get_debug_string() {
        return 'cost ' . (int) $this->cost . ($this->field ? ' field ' . $this->field : '');
    }
}
