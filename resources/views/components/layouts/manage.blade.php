@props(['title' => null])

<x-layouts.app :title="$title">
    <div class="mx-auto max-w-4xl px-6 py-10">
        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Manage</p>
        <x-tabs class="mt-2 mb-8">
            <x-tabs.item href="{{ route('manage.approvals') }}" :active="request()->routeIs('manage.approvals')">Approvals</x-tabs.item>
            @can('edit-group')
                <x-tabs.item href="{{ route('manage.members') }}" :active="request()->routeIs('manage.members')">Members</x-tabs.item>
            @endcan
        </x-tabs>

        {{ $slot }}
    </div>
</x-layouts.app>
