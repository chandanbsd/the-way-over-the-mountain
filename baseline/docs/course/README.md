# Course
covers: the course index, one chapter per outcome the system delivers

Each chapter follows one end-to-end outcome across PHP, Laravel 13, Livewire 4, Alpine.js, SQLite, and Tailwind CSS 4, linking back to [the architecture overview](../architecture/README.md).

## Chapters

1. [Register and confirm an email](01-register-and-confirm-email.md), submitting a registration with a photo through queued email verification
2. [Sign in and manage passwords](02-sign-in-and-manage-passwords.md), authenticating with Fortify, resetting passwords, and enforcing the seeded admin password change
3. [Review member registrations](03-review-member-registrations.md), approving applicants with welcome mail or rejecting them with a permanent keyed email ban
4. [Serve private profile photos](04-serve-private-profile-photos.md), checking `UserPolicy::viewPhoto` on every request and returning a placeholder when hidden
5. [Change member roles](05-change-member-roles.md), promoting or demoting approved members safely inside serialized SQLite transactions
6. [Update your profile](06-update-profile.md), validating form input and safely swapping a stored private photo
7. [Configure group settings and render public pages](07-configure-group-and-render-public-pages.md), managing `GroupSetting` and composing the Field Survey UI shell
