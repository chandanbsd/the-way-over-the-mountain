<div>
    <h1 class="font-display text-4xl font-black uppercase leading-[0.95]">Group settings</h1>
    <p class="mt-3 text-ink-soft">The name appears at the top of every page and in emails.</p>

    <form wire:submit="save" class="mt-8 flex max-w-xl flex-col gap-5" novalidate>
        <x-input name="form.name" id="name" label="Group name" wire:model="form.name" />

        <div class="flex flex-col gap-1.5">
            <label for="description" class="font-data text-[13px] font-semibold uppercase tracking-[0.14em]">Description</label>
            <textarea id="description" rows="5" wire:model="form.description" class="w-full border-[1.5px] border-ink bg-vellum px-3 py-2 font-reading text-lg text-ink"></textarea>
        </div>

        <div class="flex flex-col gap-1.5">
            <label for="default_timezone" class="font-data text-[13px] font-semibold uppercase tracking-[0.14em]">Default timezone</label>
            <select id="default_timezone" wire:model="form.default_timezone" class="w-full border-[1.5px] bg-vellum px-3 py-2 font-reading text-lg text-ink @error('form.default_timezone') border-trail @else border-ink @enderror">
                @foreach ($timezones as $timezone)
                    <option value="{{ $timezone }}">{{ $timezone }}</option>
                @endforeach
            </select>
            @error('form.default_timezone')
                <p class="text-sm font-medium text-trail">{{ $message }}</p>
            @enderror
            <p class="text-sm text-ink-soft">New hikes start with this timezone.</p>
        </div>

        <div>
            <x-button type="submit" wire:loading.attr="disabled">Save</x-button>
        </div>
    </form>
</div>
