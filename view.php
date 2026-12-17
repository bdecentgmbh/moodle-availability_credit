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
 * Pay for an activity or section with course credits.
 *
 * @package    availability_credit
 * @copyright  2021 bdecent gmbh <https://bdecent.de>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once('../../../config.php');
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/enrol/credit/lib.php');

use availability_credit\condition;

$contextid = required_param('contextid', PARAM_INT);
$id = required_param('id', PARAM_INT);
$pay = optional_param('pay', 0, PARAM_BOOL);

// The id and the context must name the same item: the cost is read from the item's restriction and the
// payment is recorded for it.
$context = context::instance_by_id($contextid);
if ($context instanceof context_module) {
    if ($context->instanceid != $id) {
        throw new moodle_exception('invalidcoursemodule', 'error');
    }
    [$course, $cm] = get_course_and_cm_from_cmid($id);
    $availability = $cm->availability;
    $item = ['contextid' => $context->id, 'sectionid' => 0];
    $returnurl = $context->get_url();
} else if ($context instanceof context_course) {
    $section = $DB->get_record('course_sections', ['id' => $id, 'course' => $context->instanceid], '*', MUST_EXIST);
    $course = get_course($context->instanceid);
    $availability = $section->availability;
    $item = ['contextid' => $context->id, 'sectionid' => $section->id];
    $returnurl = course_get_url($course, $section->section);
} else {
    throw new moodle_exception('invalidcontext', 'error');
}

require_login($course);

$credit = $availability ? condition::find_in_tree(json_decode($availability)) : null;
if (!$credit || empty($credit->cost) || (int) $credit->cost <= 0) {
    throw new moodle_exception('nocreditcondition', 'availability_credit');
}
$cost = (int) $credit->cost;
$field = (int) ($credit->field ?? 0);

$PAGE->set_url('/availability/condition/credit/view.php', ['contextid' => $contextid, 'id' => $id]);
$PAGE->set_title($course->fullname);
$PAGE->set_heading($course->fullname);

if ($DB->record_exists('availability_credit_tnx', $item + ['userid' => $USER->id])) {
    redirect($returnurl, get_string('alreadypaid', 'availability_credit'));
}

if (isguestuser()) {
    echo $OUTPUT->header();
    echo $OUTPUT->notification(get_string('paymentrequired', 'availability_credit'), 'info');
    echo $OUTPUT->continue_button(get_login_url());
    echo $OUTPUT->footer();
    die;
}

if ($pay && confirm_sesskey()) {
    if (condition::pay($USER->id, $item['contextid'], $item['sectionid'], $cost, $field)) {
        $balance = enrol_credit_plugin::get_user_credits($USER->id, $field);
        redirect($returnurl, get_string('paymentcompleted', 'availability_credit', $balance));
    }
}

if (!enrol_credit_plugin::is_usable_field($field)) {
    notice(get_string('fieldnotusable', 'enrol_credit'), new moodle_url('/course/view.php', ['id' => $course->id]));
}

$usercredits = enrol_credit_plugin::get_user_credits($USER->id, $field);
$a = ['credit_cost' => $cost, 'user_credits' => $usercredits];
if ($cost > $usercredits) {
    notice(get_string('insufficient_credits', 'enrol_credit', $a), new moodle_url('/course/view.php', ['id' => $course->id]));
}

echo $OUTPUT->header();
echo $OUTPUT->confirm(
    get_string('checkout', 'enrol_credit', $a),
    new moodle_url('/availability/condition/credit/view.php', ['contextid' => $contextid, 'id' => $id, 'pay' => 1]),
    $returnurl
);
echo $OUTPUT->footer();
