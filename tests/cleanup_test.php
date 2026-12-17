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

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/availability/condition/credit/db/upgradelib.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Tests for removing payments of deleted items and for the upgrade of section payments.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('availability_credit_upgrade_split_sections')]
final class cleanup_test extends \advanced_testcase {
    /**
     * Add a payment.
     *
     * @param int $userid
     * @param int $contextid
     * @param int $sectionid
     * @return void
     */
    protected function add_payment(int $userid, int $contextid, int $sectionid = 0): void {
        global $DB;
        $DB->insert_record('availability_credit_tnx', [
            'userid' => $userid, 'contextid' => $contextid, 'sectionid' => $sectionid, 'timeupdated' => time(),
        ]);
    }

    /**
     * Payments are removed with the activity, the section, the course and the user.
     *
     * @return void
     */
    public function test_observers(): void {
        global $DB;
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['numsections' => 2]);
        $page1 = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'section' => 2]);
        $page2 = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $coursecontextid = \context_course::instance($course->id)->id;
        $section1 = get_fast_modinfo($course)->get_section_info(1);
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();

        $this->add_payment($user->id, \context_module::instance($page1->cmid)->id);
        $this->add_payment($user->id, \context_module::instance($page2->cmid)->id);
        $this->add_payment($user->id, $coursecontextid, $section1->id);
        $this->add_payment($other->id, \context_module::instance($page2->cmid)->id);

        course_delete_module($page1->cmid);
        $this->assertEquals(3, $DB->count_records('availability_credit_tnx'));

        course_delete_section($course, $section1, true);
        $this->assertEquals(2, $DB->count_records('availability_credit_tnx'));

        delete_user($other);
        $this->assertEquals(1, $DB->count_records('availability_credit_tnx'));

        delete_course($course, false);
        $this->assertEquals(0, $DB->count_records('availability_credit_tnx'));
    }

    /**
     * The upgrade tells section payments from activity payments.
     *
     * @return void
     */
    public function test_upgrade_split_sections(): void {
        global $DB;
        $this->resetAfterTest();

        $credit = json_encode(['op' => '&', 'c' => [['type' => 'credit', 'cost' => 5]], 'showc' => [true]]);
        $course = $this->getDataGenerator()->create_course(['numsections' => 2]);
        $coursecontextid = \context_course::instance($course->id)->id;
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id, 'availability' => $credit]);
        $pagecontextid = \context_module::instance($page->cmid)->id;
        $section = get_fast_modinfo($course)->get_section_info(1);
        $DB->set_field('course_sections', 'availability', $credit, ['id' => $section->id]);
        $user = $this->getDataGenerator()->create_user();

        // Rows as stored up to 1.0: the module context for an activity, the section id for a section.
        $this->add_payment($user->id, $pagecontextid);
        $this->add_payment($user->id, $section->id);
        $this->add_payment($user->id, 999999999);

        availability_credit_upgrade_split_sections();

        $rows = array_values($DB->get_records('availability_credit_tnx', null, 'sectionid ASC', 'contextid, sectionid'));
        $this->assertCount(2, $rows);
        $this->assertEquals((object) ['contextid' => $pagecontextid, 'sectionid' => 0], $rows[0]);
        $this->assertEquals((object) ['contextid' => $coursecontextid, 'sectionid' => $section->id], $rows[1]);
    }
}
