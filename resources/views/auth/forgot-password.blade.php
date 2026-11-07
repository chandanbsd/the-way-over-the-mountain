<x-layouts.app title="Reset your password">
    <main class="mx-auto max-w-md px-6 py-12">
        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Locked out?</p>
        <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Reset your password</h1>
        <p class="mt-3 text-ink-soft">Enter your email and we will send you a link to choose a new password.</p>

        @if (session('status'))
            <x-banner tone="pending" class="mt-6">{{ session('status') }}</x-banner>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="mt-8 flex flex-col gap-5">
            @csrf
            <x-input name="email" label="Email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus />
            <div>
                <x-button type="submit">Email me a link</x-button>
            </div>
        </form>

        <p class="mt-8"><a href="{{ route('login') }}" class="text-water-text underline">Back to log in</a></p>
    </main>
</x-layouts.app>
