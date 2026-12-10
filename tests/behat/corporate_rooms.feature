@mod @mod_zoom @mod_zoom_corporate
Feature: Corporate room agenda access
  In order to organise meetings with institutional accounts
  As an authorised teacher
  I need an accessible agenda that does not disclose other course details

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email               |
      | teacher1 | Terry     | Teacher  | teacher@example.org |
      | student1 | Sam       | Student  | student@example.org |
    And the following "courses" exist:
      | fullname | shortname | format |
      | Course 1 | C1        | topics |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | student1 | C1     | student        |
    And the following config values are set as admin:
      | config           | value | plugin |
      | corporateenabled | 1     | zoom   |

  Scenario: Teacher can open and filter the accessible daily agenda
    When I am on the "C1" "mod_zoom > Rooms" page logged in as "teacher1"
    Then I should see "Room occupancy calendar"
    And I should see "Other courses remain anonymous"
    And I set the field "Date (YYYY-MM-DD)" to "2026-10-27"
    And I press "poolshow"
    Then the field "Date (YYYY-MM-DD)" matches value "2026-10-27"

  Scenario: Student cannot open the staff agenda directly
    When I log in as "student1"
    Then access to the corporate room agenda for "C1" is denied
