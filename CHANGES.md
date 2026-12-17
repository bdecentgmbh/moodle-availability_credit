# Changes

## 1.1 (2026121701)

- Moodle 5.0 to 5.3; Moodle 5.0 and Course credit enrolment (enrol_credit) 1.3 are now the minimum.
- Privacy: the payments are described, exported and deleted (the plugin claimed to store no
  personal data). Section payments are now stored in the course context with their section; the
  upgrade converts existing ones. Payments are removed with their activity, section, course or user.
- Security: like enrol_credit, only profile fields that users cannot change are used.
- New: a restriction can spend the credits of another profile field than the site-wide "Profile
  field mapping" of enrol_credit. The fields to choose from are the "Profile fields per instance"
  of enrol_credit.
- Security: the payment page only accepts an activity together with its own context (or a section
  together with its course), so a cheaper restriction can no longer unlock another item.
- Security: credits are deducted before access is granted, under a lock, so a failed deduction or a
  double submission neither grants free access nor charges twice.
- Sections can be restricted (#2), also inside nested restriction sets (#5).
- Fixed: restoring a course with a credit restriction failed.
- Fixed: the "already paid" message showed a placeholder; the payment page for guests links to the
  login page.
- PHP 8.4: nullable parameter types.
- German translation.
- PHPUnit tests, Behat features and CI for Moodle 5.0 to 5.3.

## 1.0 (2025042900)

- Moodle 4.5 compatibility.
