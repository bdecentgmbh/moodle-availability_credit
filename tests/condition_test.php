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

use core_availability\info_module;
use core_availability\info_section;
use core_availability\tree;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/enrol/credit/lib.php');

/**
 * Tests for the course credit condition.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(condition::class)]
final class condition_test extends \advanced_testcase {
    /** @var \stdClass site-wide credit profile field */
    protected $field;

    /** @var \stdClass course */
    protected $course;

    /** @var \stdClass student */
    protected $user;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();

        $CFG->enableavailability = true;
        $this->field = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'credit', 'name' => 'Credit', 'locked' => 1,
        ]);
        set_config('credit_field', $this->field->id, 'enrol_credit');

        $this->course = $this->getDataGenerator()->create_course();
        $this->user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($this->user->id, $this->course->id, 'student');
    }

    /**
     * Create a page restricted by the given availability structure.
     *
     * @param \stdClass $structure availability tree
     * @return \cm_info
     */
    protected function create_restricted_page(\stdClass $structure): \cm_info {
        $page = $this->getDataGenerator()->create_module('page', [
            'course' => $this->course->id,
            'availability' => json_encode($structure),
        ]);
        return get_fast_modinfo($this->course)->get_cm($page->cmid);
    }

    /**
     * Saving and loading keeps cost and profile field.
     *
     * @return void
     */
    public function test_save(): void {
        $structure = (object) ['type' => 'credit', 'cost' => '15', 'field' => '7'];
        $condition = new condition($structure);
        $this->assertEquals((object) ['type' => 'credit', 'cost' => 15, 'field' => 7], $condition->save());

        $condition = new condition((object) ['type' => 'credit', 'cost' => 3]);
        $this->assertEquals((object) ['type' => 'credit', 'cost' => 3], $condition->save());
        $this->assertEquals(condition::get_json(3), $condition->save());
        $this->assertEquals((object) ['type' => 'credit', 'cost' => 3, 'field' => 7], condition::get_json(3, 7));
    }

    /**
     * The credit condition is found at any depth of the tree.
     *
     * @return void
     */
    public function test_find_in_tree(): void {
        $credit = condition::get_json(5);
        $date = (object) ['type' => 'date', 'd' => '>=', 't' => 0];

        $this->assertNull(condition::find_in_tree(null));
        $this->assertNull(condition::find_in_tree(tree::get_root_json([$date])));
        $this->assertEquals($credit, condition::find_in_tree(tree::get_root_json([$date, $credit])));

        $nested = tree::get_root_json([$date, tree::get_nested_json([$date, tree::get_nested_json([$credit])])]);
        $this->assertEquals($credit, condition::find_in_tree(json_decode(json_encode($nested))));
    }

    /**
     * Paying for an activity deducts the credits once and grants access.
     *
     * @return void
     */
    public function test_pay_activity(): void {
        $cm = $this->create_restricted_page(tree::get_root_json([condition::get_json(20)]));
        $info = new info_module($cm);
        $condition = new condition(condition::get_json(20));
        $contextid = (int) $cm->context->id;

        $this->assertFalse($condition->is_available(false, $info, false, $this->user->id));
        $this->assertTrue($condition->is_available(true, $info, false, $this->user->id));

        // Not enough credits: nothing is deducted, no access.
        \enrol_credit_plugin::add_credits($this->user->id, 15);
        $this->assertFalse(condition::pay($this->user->id, $contextid, 0, 20));
        $this->assertEquals(15, \enrol_credit_plugin::get_user_credits($this->user->id));
        $this->assertFalse($condition->is_available(false, $info, false, $this->user->id));

        \enrol_credit_plugin::add_credits($this->user->id, 15);
        $this->assertTrue(condition::pay($this->user->id, $contextid, 0, 20));
        $this->assertEquals(10, \enrol_credit_plugin::get_user_credits($this->user->id));
        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
        $this->assertFalse($condition->is_available(true, $info, false, $this->user->id));

        // Paying again does not charge again.
        $this->assertTrue(condition::pay($this->user->id, $contextid, 0, 20));
        $this->assertEquals(10, \enrol_credit_plugin::get_user_credits($this->user->id));

        // Others have not paid.
        $other = $this->getDataGenerator()->create_user();
        $this->assertFalse($condition->is_available(false, $info, false, $other->id));
    }

    /**
     * Paying for a section records the section.
     *
     * @return void
     */
    public function test_pay_section(): void {
        $section = get_fast_modinfo($this->course)->get_section_info(1);
        $info = new info_section($section);
        $condition = new condition(condition::get_json(5));

        $coursecontextid = (int) \context_course::instance($this->course->id)->id;

        \enrol_credit_plugin::add_credits($this->user->id, 5);
        $this->assertTrue(condition::pay($this->user->id, $coursecontextid, (int) $section->id, 5));
        $this->assertEquals(0, \enrol_credit_plugin::get_user_credits($this->user->id));
        $this->assertTrue($condition->is_available(false, $info, false, $this->user->id));
    }

    /**
     * A condition can spend the credits of another profile field.
     *
     * @return void
     */
    public function test_pay_other_field(): void {
        $other = $this->getDataGenerator()->create_custom_profile_field([
            'datatype' => 'text', 'shortname' => 'othercredit', 'name' => 'Other credit', 'locked' => 1,
        ]);
        $cm = $this->create_restricted_page(tree::get_root_json([condition::get_json(10, $other->id)]));

        \enrol_credit_plugin::add_credits($this->user->id, 50);
        $this->assertFalse(condition::pay($this->user->id, (int) $cm->context->id, 0, 10, (int) $other->id));

        \enrol_credit_plugin::add_credits($this->user->id, 12, $other->id);
        $this->assertTrue(condition::pay($this->user->id, (int) $cm->context->id, 0, 10, (int) $other->id));
        $this->assertEquals(2, \enrol_credit_plugin::get_user_credits($this->user->id, $other->id));
        $this->assertEquals(50, \enrol_credit_plugin::get_user_credits($this->user->id));
    }

    /**
     * The description links to the payment page of the item.
     *
     * @return void
     */
    public function test_get_description(): void {
        $cm = $this->create_restricted_page(tree::get_root_json([condition::get_json(20)]));
        $info = new info_module($cm);
        $condition = new condition(condition::get_json(20));

        $description = $condition->get_description(false, false, $info);
        $this->assertStringContainsString('/availability/condition/credit/view.php?id=' . $cm->id, $description);
        $this->assertStringContainsString('contextid=' . $cm->context->id, $description);
        $this->assertEquals(get_string('notdescription', 'availability_credit'), $condition->get_description(false, true, $info));
    }
}
