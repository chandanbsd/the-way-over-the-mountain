<div>
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Approvals</h1>
    <p class="mt-3 text-ink-soft">People who confirmed their email and are waiting for you.</p>

    <div class="mt-8 flex flex-col gap-4">
        @forelse ($applicants as $applicant)
            <x-card wire:key="applicant-{{ $applicant->id }}">
                <div class="flex flex-wrap items-center gap-4">
                    <x-avatar :user="$applicant" size="lg" />
                    <div class="min-w-0 flex-1">
                        <h2 class="font-reading text-2xl font-medium">{{ $applicant->displayName() }}</h2>
                        <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">
                            Age {{ $applicant->age }} · Registered {{ $applicant->created_at->diffForHumans() }}
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <x-button wire:click="approve({{ $applicant->id }})">Approve</x-button>
                        <x-button variant="destructive" x-data x-on:click="$dispatch('open-modal', 'reject-{{ $applicant->id }}')">Reject</x-button>
                    </div>
                </div>

                <x-modal name="reject-{{ $applicant->id }}" title="Reject {{ $applicant->displayName() }}?">
                    <p>Their email address will be permanently banned and they will not be able to register again. They will not be emailed; they will see a notice when they next log in.</p>
                    <x-slot:actions>
                        <x-button wire:click="reject({{ $applicant->id }})">Reject</x-button>
                    </x-slot:actions>
                </x-modal>
            </x-card>
        @empty
            <x-card>
                <p>Nobody is waiting. New requests appear here once the person has confirmed their email.</p>
            </x-card>
        @endforelse
    </div>
</div>
