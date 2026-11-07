<x-layouts.app title="Design gallery">
    <main class="mx-auto flex max-w-4xl flex-col gap-12 px-6 py-12">
        <header>
            <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">Local only</p>
            <h1 class="font-display text-5xl font-black uppercase leading-[0.95]">Design gallery</h1>
            <p class="mt-3 text-ink-soft">Every component in every state. Compare with <code>docs/design/README.md</code>.</p>
        </header>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Buttons</h2>
            <div class="flex flex-wrap items-center gap-4">
                <x-button>Primary</x-button>
                <x-button variant="ghost">Ghost</x-button>
                <x-button variant="destructive">Destructive</x-button>
                <x-button href="#">As a link</x-button>
            </div>
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Badges</h2>
            <div class="flex gap-3">
                <x-badge>Pending</x-badge>
                <x-badge tone="woodland">Open</x-badge>
            </div>
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Stones</h2>
            <x-stones :taken="5" :total="8" />
            <x-stones :taken="0" :total="4" />
            <x-stones :taken="4" :total="4" />
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Avatars</h2>
            <div class="flex items-center gap-4">
                <x-avatar name="Maya Lind" size="sm" />
                <x-avatar name="Maya Lind" />
                <x-avatar name="Maya Lind" size="lg" />
                <x-avatar name="Deleted User" />
            </div>
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Card and legend</h2>
            <x-card>
                <x-slot:eyebrow>Hike No. 14</x-slot:eyebrow>
                <x-slot:title>Cedar Falls loop</x-slot:title>
                <x-slot:subtitle>Cedar Falls trailhead</x-slot:subtitle>
                <x-slot:legend>
                    <x-legend heading="Spots">
                        <x-stones :taken="5" :total="8" />
                        <p class="mt-1">3 open</p>
                    </x-legend>
                </x-slot:legend>
                A steady climb through cedar and fern to the falls, lunch on the rocks, and back by the ridge.
            </x-card>
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Inputs</h2>
            <x-input name="first_name" label="First name" hint="As you want it shown to the group." />
            <x-input name="age" label="Age" type="number" />
            <x-file-input name="photo" label="Photo" accept="image/*" hint="JPEG, PNG or WebP, up to 5 MB." />
            <p class="text-sm text-ink-soft">Error state (a message is attached to this field):</p>
            @php(view()->share('errors', (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['email' => 'Enter a valid email address.']))))
            <x-input name="email" label="Email" />
            @php(view()->share('errors', new \Illuminate\Support\ViewErrorBag))
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Banners</h2>
            <x-banner tone="unverified">Check your email to confirm your address</x-banner>
            <x-banner tone="pending">Your membership is pending approval</x-banner>
            <x-banner tone="rejected">Your registration wasn't accepted</x-banner>
            <x-banner tone="blocked">Your account is blocked</x-banner>
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Tabs</h2>
            <x-tabs>
                <x-tabs.item href="#" :active="true">Upcoming hikes</x-tabs.item>
                <x-tabs.item href="#">My hikes</x-tabs.item>
                <x-tabs.item href="#">About</x-tabs.item>
            </x-tabs>
        </section>

        <section class="flex flex-col gap-4">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Modal and toast</h2>
            <div class="flex flex-wrap gap-4">
                <x-button variant="destructive" x-data x-on:click="$dispatch('open-modal', 'demo')">Open modal</x-button>
                <x-button variant="ghost" x-data x-on:click="$dispatch('toast', { message: 'Saved', tone: 'success' })">Success toast</x-button>
                <x-button variant="ghost" x-data x-on:click="$dispatch('toast', { message: 'Heads up' })">Notice toast</x-button>
            </div>
            <x-modal name="demo" title="Reject this person?">
                <p>They will not be able to register again.</p>
                <x-slot:actions><x-button>Reject</x-button></x-slot:actions>
            </x-modal>
        </section>
    </main>
</x-layouts.app>
