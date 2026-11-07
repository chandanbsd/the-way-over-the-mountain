<x-layouts.app title="Log in">
    <main class="mx-auto max-w-md px-6 py-12">
        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Welcome back</p>
        <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Log in</h1>

        @if (session('status'))
            <x-banner tone="pending" class="mt-6">{{ session('status') }}</x-banner>
        @endif

        <form method="POST" action="{{ route('login.store') }}" class="mt-8 flex flex-col gap-5">
            @csrf
            <x-input name="email" label="Email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus />
            <x-input name="password" label="Password" type="password" autocomplete="current-password" required />

            <div class="flex items-center gap-6">
                <x-button type="submit">Log in</x-button>
                <a href="{{ route('password.request') }}" class="font-data text-sm font-semibold uppercase tracking-[0.14em] text-water-text underline">Forgot your password?</a>
            </div>
        </form>

        <p class="mt-8 text-ink-soft">New here? <a href="{{ route('register') }}" class="text-water-text underline">Register</a>.</p>
    </main>
</x-layouts.app>
