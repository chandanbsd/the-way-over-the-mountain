# File map
covers: what each folder of the repository holds and which document explains it

## Folders

| Path | What it holds | Explained in |
|---|---|---|
| `.github/workflows/` | GitHub Actions CI (`ci.yml`) and baseline doc check (`baseline.yml`). | [deploy/README.md](../deploy/README.md) |
| `app/Actions/` | Single-purpose domain action classes (`ApproveMember`, `RejectMember`, `RegisterMember`, `StoreProfilePhoto`, `ChangeMemberRole`, `UpdateProfile`, `ChangePassword`, `UpdateGroupSettings`). | [architecture/README.md](../architecture/README.md), [course/README.md](../course/README.md) |
| `app/Actions/Fortify/` | Fortify password-reset implementation (`ResetUserPassword`). | [course/02-sign-in-and-manage-passwords.md](../course/02-sign-in-and-manage-passwords.md) |
| `app/Enums/` | Backed PHP enums for `Role` and `MemberStatus`. | [architecture/README.md](../architecture/README.md), [features/users-and-access.md](../features/users-and-access.md) |
| `app/Http/Controllers/` | Invokable `ProfilePhotoController` serving private photos or the placeholder SVG. | [course/04-serve-private-profile-photos.md](../course/04-serve-private-profile-photos.md) |
| `app/Http/Middleware/` | `EnsurePasswordIsChanged` middleware forcing first-time admin password updates. | [course/02-sign-in-and-manage-passwords.md](../course/02-sign-in-and-manage-passwords.md) |
| `app/Livewire/Concerns/` | `MapsActionErrors` trait translating action validation keys to `form.*` keys. | [course/01-register-and-confirm-email.md](../course/01-register-and-confirm-email.md) |
| `app/Livewire/Forms/` | `Livewire\Form` objects (`RegisterForm`, `ProfileForm`, `PasswordForm`, `GroupForm`). | [course/01-register-and-confirm-email.md](../course/01-register-and-confirm-email.md), [course/06-update-profile.md](../course/06-update-profile.md), [course/07-configure-group-and-render-public-pages.md](../course/07-configure-group-and-render-public-pages.md) |
| `app/Livewire/Manage/` | Staff/admin management components (`Approvals`, `Members`, `Group`). | [course/03-review-member-registrations.md](../course/03-review-member-registrations.md), [course/05-change-member-roles.md](../course/05-change-member-roles.md), [course/07-configure-group-and-render-public-pages.md](../course/07-configure-group-and-render-public-pages.md) |
| `app/Livewire/Pages/` | Public and account Livewire pages (`UpcomingHikes`, `MyHikes`, `About`, `Register`, `Account`, `ChangePassword`). | [course/01-register-and-confirm-email.md](../course/01-register-and-confirm-email.md), [course/02-sign-in-and-manage-passwords.md](../course/02-sign-in-and-manage-passwords.md), [course/06-update-profile.md](../course/06-update-profile.md), [course/07-configure-group-and-render-public-pages.md](../course/07-configure-group-and-render-public-pages.md) |
| `app/Mail/` | Queued `MembershipApproved` mailable. | [course/03-review-member-registrations.md](../course/03-review-member-registrations.md) |
| `app/Models/` | Eloquent models (`User`, `BannedEmail`, `GroupSetting`) and scopes. | [architecture/README.md](../architecture/README.md) |
| `app/Notifications/` | Queued email verification notification (`QueuedVerifyEmail`). | [course/01-register-and-confirm-email.md](../course/01-register-and-confirm-email.md) |
| `app/Policies/` | `UserPolicy` authorization rules for members and photos. | [architecture/README.md](../architecture/README.md), [features/users-and-access.md](../features/users-and-access.md) |
| `app/Providers/` | `AppServiceProvider` (HTTPS scheme, gates) and `FortifyServiceProvider` (auth views, login throttle). | [course/02-sign-in-and-manage-passwords.md](../course/02-sign-in-and-manage-passwords.md), [course/03-review-member-registrations.md](../course/03-review-member-registrations.md) |
| `app/Rules/` | `EmailCanRegister` validation rule checking existing and banned emails uniformly. | [course/01-register-and-confirm-email.md](../course/01-register-and-confirm-email.md) |
| `baseline/adr/` | Architecture Decision Records (`0001`–`0015`) steering implementation. | [architecture/README.md](../architecture/README.md) |
| `baseline/standards/` | Coding and design standards (`actions-and-policies`, `class-based-livewire-and-blade-components`, `field-survey-design-language`, `php-conventions`). | [architecture/README.md](../architecture/README.md) |
| `bootstrap/` | Laravel application bootstrap (`app.php` trusted proxies & middleware, `providers.php`). | [architecture/README.md](../architecture/README.md), [deploy/README.md](../deploy/README.md) |
| `config/` | Framework and app configuration (`hiking.php`, `fortify.php`, `database.php`, `filesystems.php`, `mail.php`, `queue.php`, `session.php`). | [deploy/README.md](../deploy/README.md) |
| `database/factories/` | `UserFactory` test/seed state factory. | [architecture/README.md](../architecture/README.md) |
| `database/migrations/` | SQLite schema migrations (`users`, `password_reset_tokens`, `sessions`, `cache`, `jobs`, `group_settings`, `banned_emails`). | [architecture/README.md](../architecture/README.md) |
| `database/seeders/` | `DatabaseSeeder` and idempotent `AdminSeeder`. | [course/02-sign-in-and-manage-passwords.md](../course/02-sign-in-and-manage-passwords.md), [deploy/README.md](../deploy/README.md) |
| `docker/` | Container runtime files (`Caddyfile`, `entrypoint.sh`, `php.ini`, `supervisord.conf`). | [deploy/README.md](../deploy/README.md) |
| `docs/` | Pre-existing project documentation outside `baseline/docs/` (`README.md`, `architecture.md`, `adr/`, `deploy/`, `design/`, `learn/`). | [architecture/README.md](../architecture/README.md) |
| `public/images/` | Static public image assets (`placeholder-avatar.svg`). | [course/04-serve-private-profile-photos.md](../course/04-serve-private-profile-photos.md) |
| `resources/css/` | Tailwind CSS 4 entry point, locally bundled `@fontsource` imports, and Field Survey `@theme` tokens (`app.css`). | [course/07-configure-group-and-render-public-pages.md](../course/07-configure-group-and-render-public-pages.md) |
| `resources/js/` | Vite JavaScript entry point (`app.js`). | [course/07-configure-group-and-render-public-pages.md](../course/07-configure-group-and-render-public-pages.md) |
| `resources/views/auth/` | Plain Blade views for Fortify login, password reset, and email verification screens. | [course/02-sign-in-and-manage-passwords.md](../course/02-sign-in-and-manage-passwords.md) |
| `resources/views/components/` | Hand-built anonymous Blade UI primitives, layouts (`layouts/`), and tabs (`tabs/`). | [course/07-configure-group-and-render-public-pages.md](../course/07-configure-group-and-render-public-pages.md) |
| `resources/views/livewire/` | Blade templates paired with `Manage/*` and `Pages/*` Livewire components. | [course/README.md](../course/README.md) |
| `resources/views/mail/` | Markdown mail views (`membership-approved.blade.php`). | [course/03-review-member-registrations.md](../course/03-review-member-registrations.md) |
| `resources/views/vendor/mail/` | Field Survey email stylesheet (`html/themes/default.css`). | [course/03-review-member-registrations.md](../course/03-review-member-registrations.md) |
| `routes/` | HTTP (`web.php`) and Artisan (`console.php`) route definitions. | [architecture/README.md](../architecture/README.md) |
| `storage/app/private/` | Local private disk root (`profile-photos/*.jpg` at runtime; `/data/storage/app/private/` in Docker). | [course/04-serve-private-profile-photos.md](../course/04-serve-private-profile-photos.md), [deploy/README.md](../deploy/README.md) |
