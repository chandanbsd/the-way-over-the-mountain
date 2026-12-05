# Password reset emails are sent synchronously rather than queued
kind: breaks-rule
about: baseline/adr/0011-email-for-verification-and-approval.md

`baseline/adr/0011-email-for-verification-and-approval.md` states that registration verification, password reset, and membership approval emails are all sent queued, whereas `app/Models/User.php` only overrides `sendEmailVerificationNotification()` (`QueuedVerifyEmail`) and leaves Laravel's synchronous `Illuminate\Auth\Notifications\ResetPassword` un-overridden.
Either override `sendPasswordResetNotification()` on `App\Models\User` with a `ShouldQueue` notification or amend ADR 0011 to cover verification and approval only.
