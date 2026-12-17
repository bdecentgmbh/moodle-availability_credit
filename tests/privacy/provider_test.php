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
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;

/**
 * Tests for the privacy provider.
 *
 * @package    availability_credit
 * @copyright  2026 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /** @var \context_module context of the paid page */
    protected $modulecontext;

    /** @var \context_course course context, holds the section payments */
    protected $coursecontext;

    /** @var \section_info paid section */
    protected $section;

    /** @var \stdClass user with an activity and a section payment */
    protected $user1;

    /** @var \stdClass user with an activity payment */
    protected $user2;

    #[\Override]
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course(['numsections' => 2]);
        $page = $this->getDataGenerator()->create_module('page', ['course' => $course->id]);
        $this->modulecontext = \context_module::instance($page->cmid);
        $this->coursecontext = \context_course::instance($course->id);
        $this->section = get_fast_modinfo($course)->get_section_info(1);
        $this->user1 = $this->getDataGenerator()->create_user();
        $this->user2 = $this->getDataGenerator()->create_user();

        $add = function ($userid, $contextid, $sectionid) use ($DB) {
            $DB->insert_record('availability_credit_tnx', [
                'userid' => $userid, 'contextid' => $contextid, 'sectionid' => $sectionid, 'timeupdated' => time(),
            ]);
        };
        $add($this->user1->id, $this->modulecontext->id, 0);
        $add($this->user1->id, $this->coursecontext->id, $this->section->id);
        $add($this->user2->id, $this->modulecontext->id, 0);
    }

    /**
     * The table is described.
     *
     * @return void
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('availability_credit'))->get_collection();
        $this->assertCount(2, $items);
        $this->assertEquals('availability_credit_tnx', $items[0]->get_name());
    }

    /**
     * Contexts and users with payments are found.
     *
     * @return void
     */
    public function test_get_contexts_and_users(): void {
        $contextids = provider::get_contexts_for_userid($this->user1->id)->get_contextids();
        sort($contextids);
        $expected = [$this->coursecontext->id, $this->modulecontext->id];
        sort($expected);
        $this->assertEquals($expected, $contextids);
        $this->assertEquals([$this->modulecontext->id], provider::get_contexts_for_userid($this->user2->id)->get_contextids());

        $userlist = new userlist($this->modulecontext, 'availability_credit');
        provider::get_users_in_context($userlist);
        $userids = $userlist->get_userids();
        sort($userids);
        $this->assertEquals([$this->user1->id, $this->user2->id], $userids);

        $userlist = new userlist($this->coursecontext, 'availability_credit');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->user1->id], $userlist->get_userids());
    }

    /**
     * Payments are exported per context.
     *
     * @return void
     */
    public function test_export_user_data(): void {
        $contextlist = new approved_contextlist(
            $this->user1,
            'availability_credit',
            [$this->modulecontext->id, $this->coursecontext->id]
        );
        provider::export_user_data($contextlist);

        $path = [get_string('privacy:path', 'availability_credit')];
        $data = writer::with_context($this->modulecontext)->get_data($path);
        $this->assertCount(1, $data->payments);
        $this->assertObjectNotHasProperty('section', $data->payments[0]);

        $data = writer::with_context($this->coursecontext)->get_data($path);
        $this->assertCount(1, $data->payments);
        $this->assertEquals(get_section_name($this->section->course, $this->section), $data->payments[0]->section);
    }

    /**
     * Deleting a context removes all its payments.
     *
     * @return void
     */
    public function test_delete_data_for_all_users_in_context(): void {
        global $DB;

        provider::delete_data_for_all_users_in_context($this->modulecontext);
        $this->assertFalse($DB->record_exists('availability_credit_tnx', ['contextid' => $this->modulecontext->id]));
        $this->assertTrue($DB->record_exists('availability_credit_tnx', ['contextid' => $this->coursecontext->id]));
    }

    /**
     * Deleting a user's data removes only that user's payments in the approved contexts.
     *
     * @return void
     */
    public function test_delete_data_for_user(): void {
        global $DB;

        provider::delete_data_for_user(new approved_contextlist(
            $this->user1,
            'availability_credit',
            [$this->coursecontext->id]
        ));
        $this->assertFalse($DB->record_exists(
            'availability_credit_tnx',
            ['userid' => $this->user1->id, 'sectionid' => $this->section->id]
        ));
        $this->assertTrue($DB->record_exists('availability_credit_tnx', ['userid' => $this->user1->id, 'sectionid' => 0]));
        $this->assertEquals(2, $DB->count_records('availability_credit_tnx'));
    }

    /**
     * Deleting users in a context removes only their payments there.
     *
     * @return void
     */
    public function test_delete_data_for_users(): void {
        global $DB;

        provider::delete_data_for_users(new approved_userlist($this->modulecontext, 'availability_credit', [$this->user2->id]));
        $this->assertFalse($DB->record_exists('availability_credit_tnx', ['userid' => $this->user2->id]));
        $this->assertEquals(2, $DB->count_records('availability_credit_tnx', ['userid' => $this->user1->id]));
    }
}
