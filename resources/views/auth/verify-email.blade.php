<x-layouts.app title="Confirm your email">
    <main class="mx-auto max-w-md px-6 py-12">
        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">One more step</p>
        <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Check your email</h1>
        <p class="mt-3 text-ink-soft">
            We sent a link to confirm your address. Once you have confirmed it, an organizer can review your request.
        </p>

        @if (session('status') === \Laravel\Fortify\Fortify::VERIFICATION_LINK_SENT)
            <x-banner tone="pending" class="mt-6">A new link is on its way.</x-banner>
        @endif

        <div class="mt-8 flex items-center gap-6">
            <form method="POST" action="{{ route('verification.send') }}">
                @csrf
                <x-button type="submit">Send the link again</x-button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-button type="submit" variant="ghost">Log out</x-button>
            </form>
        </div>
    </main>
</x-layouts.app>
