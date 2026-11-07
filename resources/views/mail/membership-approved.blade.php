<x-mail::message>
# Welcome, {{ $member->first_name }}

An organizer has approved your membership in **{{ $groupName }}**.

You can now see who else is in the group and who is coming on each hike.

<x-mail::button :url="$url">
Visit the group
</x-mail::button>

See you on the trail,<br>
{{ $groupName }}
</x-mail::message>
