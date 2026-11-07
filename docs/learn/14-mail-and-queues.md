# 14. Mail and queues

## Why we send mail

Three messages ([ADR 0011](../adr/0011-email-for-verification-and-approval.md)): confirm your email, reset your password, and "your membership is approved".

```mermaid
sequenceDiagram
    participant P as Register page
    participant A as RegisterMember
    participant E as Registered event
    participant Q as Queue (database)
    participant W as Queue worker
    participant S as SMTP server
    P->>A: handle(data, photo)
    A->>E: fire Registered
    E->>Q: store "send QueuedVerifyEmail" as a job
    A-->>P: done, the page answers immediately
    W->>Q: pick up the job
    W->>S: send the email
```

## Events and listeners

When something notable happens, code **fires an event**; other code **listens**. `RegisterMember` ends with:

```php
event(new Registered($user));
```

Laravel ships a listener for this event. If the user implements `MustVerifyEmail`, it calls `$user->sendEmailVerificationNotification()`. Our `User` overrides that method:

```php
public function sendEmailVerificationNotification(): void
{
    $this->notify(new QueuedVerifyEmail);
}
```

## Notifications

A **notification** is a message sent by one or more channels (here, mail). Laravel's built-in `VerifyEmail` builds the message and a **signed URL**: a link carrying a signature, so it cannot be forged or changed. Fortify provides the route that handles the click and marks `email_verified_at`.

## Queues

Sending mail can be slow or fail. A **queue** moves slow work out of the web request: the request stores a *job* ("send this"), answers at once, and a separate **worker** process does the job.

```php
class QueuedVerifyEmail extends VerifyEmail implements ShouldQueue
{
    use Queueable;
}
```

`implements ShouldQueue` is all it takes: Laravel stores the notification as a job instead of sending it immediately.

| Setting | Our value | Meaning |
|---|---|---|
| `QUEUE_CONNECTION` | `database` | jobs are rows in the `jobs` table of the same SQLite file |
| worker | `php artisan queue:work` | runs jobs; in Docker it runs next to the web server (chapter 18) |

A failing job is retried and eventually recorded in `failed_jobs`; the person has already been registered either way.

## Mail settings

In `.env`:

```
MAIL_MAILER=log        # development: write emails to storage/logs/laravel.log
# MAIL_MAILER=smtp     # production, with MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD
MAIL_FROM_ADDRESS="hello@example.com"
```

With `log`, find the confirmation link in the log file. The admin sees a warning in Manage while the mailer is `log` or `array` (chapter 17), because real members will not receive anything.

## Testing

```php
Notification::fake();                       // intercept; nothing is sent
submitRegistration();
Notification::assertSentTo($user, QueuedVerifyEmail::class);
```

We also prove registration survives a broken mail server: with the `database` queue and a mailer pointing nowhere, the user row exists and one job is waiting. Mail is never attempted during the request.

## Next

Chapter 15: logging in.
