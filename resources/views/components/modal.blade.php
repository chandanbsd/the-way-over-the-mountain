@props(['name', 'title'])

<div
    x-data="{ open: false }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-modal.window="open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-{{ $name }}-title"
    class="fixed inset-0 z-50 flex items-center justify-center p-4"
>
    <div class="absolute inset-0 bg-ink/60" x-on:click="open = false"></div>

    <div x-trap.noscroll="open" class="relative w-full max-w-md border-[1.5px] border-ink bg-vellum p-6 shadow-[4px_4px_0_var(--color-ink)]">
        <h2 id="modal-{{ $name }}-title" class="mb-3 font-reading text-2xl font-medium">{{ $title }}</h2>
        <div>{{ $slot }}</div>
        <div class="mt-6 flex justify-end gap-3">
            @isset($actions)
                {{ $actions }}
            @endisset
            <x-button variant="ghost" x-on:click="open = false">Cancel</x-button>
        </div>
    </div>
</div>
