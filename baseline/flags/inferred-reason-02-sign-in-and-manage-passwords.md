# Inferred reason in course chapter 02 (disallowing reuse of current password)
kind: inferred-reason
about: baseline/docs/course/02-sign-in-and-manage-passwords.md

The chapter marks one inferred reason: why `app/Actions/ChangePassword.php` rejects setting `$newPassword` equal to the current password (inferred from the `must_change_password` workflow so a seeded admin cannot keep `ADMIN_PASSWORD`).
Confirm whether that rationale matches intent or add a docblock note in `ChangePassword`.
