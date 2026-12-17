@availability @availability_credit @javascript
Feature: availability_credit
  In order to sell course content for course credits
  As a teacher
  I need to set credit conditions which students pay with their credits

  Background:
    Given the following "custom profile fields" exist:
      | datatype | shortname     | name           | visible | locked |
      | text     | credit        | Credit         | 0       | 1      |
      | text     | productcredit | Product credit | 0       | 1      |
    And the following "courses" exist:
      | fullname | shortname | format |
      | Course 1 | C1        | topics |
    And the following "users" exist:
      | username | firstname | lastname | profile_field_credit | profile_field_productcredit |
      | teacher1 | Teacher   | One      | 0                    | 0                           |
      | student1 | Student   | One      | 30                   | 50                          |
      | student2 | Student   | Two      | 5                    | 0                           |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following config values are set as admin:
      | enableavailability | 1 |
    And the following "activities" exist:
      | activity | course | name   | intro | content      | section |
      | page     | C1     | Page 1 | Test  | Page content | 1       |
    And I log in as "admin"
    And I navigate to "Plugins > Enrolments > Manage enrol plugins" in site administration
    And I click on "Enable" "link" in the "Course credit enrolment" "table_row"
    And I navigate to "Plugins > Enrolments > Course credit enrolment" in site administration
    And I set the field "Profile field mapping" to "Credit (credit)"
    And I set the field "Profile fields per instance" to "Product credit (productcredit)"
    And I press "Save changes"
    And I log out

  Scenario: Students pay for an activity with their credits
    Given I am on the "Page 1" "page activity editing" page logged in as teacher1
    And I expand all fieldsets
    And I click on "Add restriction..." "button"
    And I click on "Course credit payment" "button" in the "Add restriction..." "dialogue"
    And I set the field "Cost" to "20"
    And I press "Save and return to course"
    And I log out
    When I am on the "Course 1" course page logged in as student1
    Then I should see "you use your course credits" in the "region-main" "region"
    And I click on "course credits" "link" in the "region-main" "region"
    And I should see "20 course credits will be deducted from your balance of 30."
    And I press "Continue"
    And I should see "leaving a balance of 10"
    And I should see "Page content"
    And I log out
    And I am on the "Course 1" course page logged in as student2
    And I click on "course credits" "link" in the "region-main" "region"
    And I should see "You have insufficient course credits to enroll. 20 credits are required, your balance is 5."

  Scenario: A restriction spends the credits of the profile field chosen for it
    Given I am on the "Page 1" "page activity editing" page logged in as teacher1
    And I expand all fieldsets
    And I click on "Add restriction..." "button"
    And I click on "Course credit payment" "button" in the "Add restriction..." "dialogue"
    And I set the field "Cost" to "20"
    And I set the field with xpath "//select[@name='field']" to "Product credit (productcredit)"
    And I press "Save and return to course"
    And I log out
    When I am on the "Course 1" course page logged in as student1
    And I click on "course credits" "link" in the "region-main" "region"
    Then I should see "20 course credits will be deducted from your balance of 50."
    And I press "Continue"
    And I should see "leaving a balance of 30"
    And I should see "Page content"

  Scenario: Students pay for a section with their credits
    Given I am on the "Course 1" course page logged in as teacher1
    And I turn editing mode on
    And I edit the section "1"
    And I expand all fieldsets
    And I click on "Add restriction..." "button"
    And I click on "Course credit payment" "button" in the "Add restriction..." "dialogue"
    And I set the field "Cost" to "15"
    And I press "Save changes"
    And I log out
    When I am on the "Course 1" course page logged in as student1
    And I click on "course credits" "link" in the "region-main" "region"
    Then I should see "15 course credits will be deducted from your balance of 30."
    And I press "Continue"
    And I should see "leaving a balance of 15"
    And I should see "Page 1"
    And I am on the "Course 1" course page
    And I should not see "you use your course credits"
