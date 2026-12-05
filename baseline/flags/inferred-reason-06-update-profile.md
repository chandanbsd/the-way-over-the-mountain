# Inferred reasons in course chapter 06 (updateProfile status scope and separate ProfileForm)
kind: inferred-reason
about: baseline/docs/course/06-update-profile.md

The chapter marks two inferred reasons: (1) why `UserPolicy::updateProfile()` allows `Pending` and `Approved` users while excluding `Rejected` and `Blocked` accounts (correcting typos while under review vs. preventing rejected/hidden accounts from altering profile data), and (2) why `ProfileForm` is separate from `RegisterForm` (avoiding conditional validation rules).
Confirm both reasons or add docblock notes in `UserPolicy` and `ProfileForm`.
