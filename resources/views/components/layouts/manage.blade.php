@props(['title' => null])

<x-layouts.app :title="$title">
    <div class="mx-auto max-w-4xl px-6 py-10">
        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Manage</p>
        <x-tabs class="mt-2 mb-8">
            <x-tabs.item href="{{ route('manage.approvals') }}" :active="request()->routeIs('manage.approvals')">Approvals</x-tabs.item>
            @can('edit-group')
                <x-tabs.item href="{{ route('manage.members') }}" :active="request()->routeIs('manage.members')">Members</x-tabs.item>
                <x-tabs.item href="{{ route('manage.group') }}" :active="request()->routeIs('manage.group')">Group</x-tabs.item>
            @endcan
        </x-tabs>

        @if (in_array(config('mail.default'), ['log', 'array']))
            <x-banner tone="pending" class="mb-8 border-[1.5px]">
                No mail server is set up, so confirmation and approval emails are not being delivered. Set the MAIL_ values in your .env file.
            </x-banner>
        @endif

        {{ $slot }}
    </div>
</x-layouts.app>
