<div>
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Members</h1>
    <p class="mt-3 text-ink-soft">Organizers can post hikes and review registrations. Admins can also change roles and group settings. You cannot change your own role.</p>

    <ul class="mt-8 flex flex-col divide-y divide-contour border-[1.5px] border-ink bg-vellum">
        @foreach ($members as $member)
            <li wire:key="member-{{ $member->id }}" class="flex flex-wrap items-center gap-4 p-4">
                <x-avatar :user="$member" />
                <div class="min-w-0 flex-1">
                    <p class="font-reading text-xl">{{ $member->displayName() }}</p>
                    <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">{{ $member->email }}</p>
                </div>

                <div class="flex flex-col gap-1">
                    <label for="role-{{ $member->id }}" class="font-data text-[13px] font-semibold uppercase tracking-[0.14em]">Role</label>
                    <select
                        id="role-{{ $member->id }}"
                        wire:change="changeRole({{ $member->id }}, $event.target.value)"
                        @disabled($member->is(auth()->user()))
                        class="border-[1.5px] border-ink bg-vellum px-3 py-2 font-data text-[15px] font-semibold uppercase tracking-[0.12em] disabled:opacity-60"
                    >
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected($member->role === $role)>{{ $role->value }}</option>
                        @endforeach
                    </select>
                </div>
            </li>
        @endforeach
    </ul>
</div>
