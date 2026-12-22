# Changelog

## 2.0.0 (unreleased)

- Requires PHP 8.2+ and Laravel 12 or 13 (`illuminate/database` and `illuminate/support`; the whole
  `laravel/framework` is not needed).
- Fixed: without a published config every query failed (`posts.""`): the defaults are merged now.
- Fixed: `moderated_by` called an undefined `user()` function (#1 fixed it for one id; the query update had
  it too); without a signed-in user it is `null`.
- Fixed: an unknown id threw "Call to a member function on null"; it throws `ModelNotFoundException`.
- Fixed: after `markApproved()` and the other `mark*()` methods the model was dirty (serialized dates were
  set as raw attributes); it now matches the database.
- `moderated_at` is cast with `mergeCasts()` instead of overriding `getDates()`.
- The config can be published with the `moderation-config` tag (`config` still works).
- README, tests (PHPUnit, Testbench, SQLite) and CI.
