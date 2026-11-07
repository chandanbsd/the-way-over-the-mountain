<main class="mx-auto max-w-4xl px-6 py-10">
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">My hikes</h1>

    <x-card class="relative mt-8 overflow-hidden">
        <x-contours class="absolute -right-6 -bottom-4 w-80" />
        <div class="relative">
            @auth
                <p class="font-reading text-2xl font-medium">You haven't signed up for any hikes yet.</p>
                <p class="mt-2 text-ink-soft">Hikes you join will be listed here.</p>
            @else
                <p class="font-reading text-2xl font-medium">Log in to see your hikes.</p>
                <p class="mt-2 text-ink-soft">Members sign up for hikes once an organizer has approved them.</p>
                <div class="mt-4 flex gap-3">
                    <x-button :href="route('login')">Log in</x-button>
                    <x-button :href="route('register')" variant="ghost">Register</x-button>
                </div>
            @endauth
        </div>
    </x-card>
</main>
