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
 * Language strings.
 *
 * @package availability_credit
 * @copyright 2021 bdecent gmbh <https://bdecent.de>
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['ajaxerror'] = 'Error contacting server';
$string['alreadypaid'] = 'You have already paid for this with your course credits.';
$string['cost'] = 'Cost';
$string['creditaccepted'] = 'Course credits accepted';
$string['description'] = 'Require users to make a payment via course credits to access the activity or resource.';
$string['eitherdescription'] = 'you use your <a href="{$a}">course credits</a>';
$string['error_cost'] = 'You must provide a cost and it must be greater than 0.';
$string['error_cost_must_number'] = 'The cost must be a whole number.';
$string['field'] = 'Credits profile field';
$string['fieldmissing'] = 'Profile field {$a} (not available)';
$string['nocreditcondition'] = 'There is no course credit restriction on this activity or section.';
$string['notdescription'] = 'you have not used your course credits';
$string['paymentcompleted'] = 'The credit cost was deducted from your available credits leaving a balance of {$a}. Thank you.';
$string['paymentrequired'] = 'You must use your course credits to access the activity or resource.';
$string['pluginname'] = 'Restriction by Course credit';
$string['privacy:metadata:availability_credit_tnx'] = 'Payments made with course credits for restricted activities and sections.';
$string['privacy:metadata:availability_credit_tnx:contextid'] = 'The activity, or the course of the section, that was paid for.';
$string['privacy:metadata:availability_credit_tnx:sectionid'] = 'The section that was paid for.';
$string['privacy:metadata:availability_credit_tnx:timeupdated'] = 'The time of the payment.';
$string['privacy:metadata:availability_credit_tnx:userid'] = 'The user who paid.';
$string['privacy:metadata:core_user'] = 'The credits are deducted from a custom user profile field, which is part of the user\'s profile.';
$string['privacy:path'] = 'Course credit payments';
$string['sendpaymentbutton'] = 'Purchase via available credits';
$string['title'] = 'Course credit payment';
