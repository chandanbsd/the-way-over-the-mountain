# Inferred reason in course chapter 03 (silent rejection without outbound email)
kind: inferred-reason
about: baseline/docs/course/03-review-member-registrations.md

The chapter marks one inferred reason: why `app/Actions/RejectMember.php` avoids sending an email on rejection (docblock states the behavior, while avoiding hostile outbound notifications is inferred).
Confirm the reason or expand the docblock in `RejectMember`.
