<main class="mx-auto max-w-4xl px-6 py-10">
    <section class="relative overflow-hidden border-b border-contour pb-8">
        <x-contours class="absolute -right-8 -top-4 w-96" />
        <div class="relative">
            <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">About the group</p>
            <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">{{ $group->name }}</h1>
            @if ($group->description)
                <p class="mt-4 max-w-2xl whitespace-pre-line">{{ $group->description }}</p>
            @endif
        </div>
    </section>

    <section class="mt-8">
        <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Admins and organizers</h2>
        <ul class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($staff as $person)
                <li class="flex items-center gap-4 border-[1.5px] border-ink bg-vellum p-4">
                    <x-avatar :user="$person" size="lg" />
                    <div>
                        <p class="font-reading text-xl">{{ $person->displayName() }}</p>
                        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">{{ $person->role->value }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    @if ($members !== null)
        <section class="mt-10">
            <h2 class="font-data text-sm font-semibold uppercase tracking-[0.16em]">Members</h2>
            <ul class="mt-4 grid gap-3 sm:grid-cols-2">
                @foreach ($members as $member)
                    <li data-member-entry class="flex items-center gap-3 border border-contour bg-vellum p-3">
                        <x-avatar :user="$member" />
                        <span class="font-reading text-lg">{{ $member->displayName() }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</main>
