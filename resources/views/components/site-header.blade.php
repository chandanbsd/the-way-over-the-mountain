@php
    $group = \App\Models\GroupSetting::current();
    $user = auth()->user();
    $bannerTone = $user?->bannerTone();
    $bannerWords = [
        'unverified' => 'Check your email to confirm your address',
        'pending' => 'Your membership is pending approval',
        'rejected' => "Your registration wasn't accepted",
        'blocked' => 'Your account is blocked',
    ];
@endphp

<header>
    @if ($bannerTone)
        <x-banner :tone="$bannerTone">{{ $bannerWords[$bannerTone] }}</x-banner>
    @endif

    <div class="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-4 px-6 pt-6">
        <a href="{{ route('home') }}" class="font-display text-2xl font-black uppercase leading-[0.95] text-ink no-underline">{{ $group->name }}</a>

        <div class="flex items-center gap-4">
            @auth
                @can('access-manage')
                    <a href="{{ route('manage.approvals') }}" class="font-data text-sm font-semibold uppercase tracking-[0.14em] text-ink no-underline">Manage</a>
                @endcan

                <div x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false" class="relative">
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open" aria-haspopup="true" class="flex items-center gap-2">
                        <x-avatar :user="$user" size="sm" />
                        <span class="font-data text-sm font-semibold uppercase tracking-[0.14em]">{{ $user->displayName() }}</span>
                    </button>

                    <div x-show="open" x-cloak class="absolute right-0 z-40 mt-2 flex w-56 flex-col gap-3 border-[1.5px] border-ink bg-vellum p-4">
                        @can('updateProfile', $user)
                            <a href="{{ route('account') }}" class="font-data text-sm font-semibold uppercase tracking-[0.14em] text-ink no-underline">Your profile</a>
                        @endcan
                        <a href="{{ route('account.password') }}" class="font-data text-sm font-semibold uppercase tracking-[0.14em] text-ink no-underline">Change password</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-button type="submit" variant="ghost" class="w-full">Log out</x-button>
                        </form>
                    </div>
                </div>
            @else
                <x-button :href="route('login')" variant="ghost">Log in</x-button>
                <x-button :href="route('register')">Register</x-button>
            @endauth
        </div>
    </div>

    <div class="mx-auto mt-6 max-w-4xl px-6">
    <x-tabs>
        <x-tabs.item href="{{ route('home') }}" :active="request()->routeIs('home')">Upcoming hikes</x-tabs.item>
        <x-tabs.item href="{{ route('my-hikes') }}" :active="request()->routeIs('my-hikes')">My hikes</x-tabs.item>
        <x-tabs.item href="{{ route('about') }}" :active="request()->routeIs('about')">About</x-tabs.item>
    </x-tabs>
    </div>
</header>
