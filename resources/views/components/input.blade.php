@props(['name', 'label', 'type' => 'text', 'hint' => null])

@php
    $id = $attributes->get('id', $name);
    $error = isset($errors) ? $errors->first($name) : null;
    $describedBy = collect([$error ? "$id-error" : null, $hint ? "$id-hint" : null])->filter()->implode(' ');
@endphp

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="font-data text-[13px] font-semibold uppercase tracking-[0.14em]">{{ $label }}</label>

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->except('id')->class([
            'w-full border-[1.5px] bg-vellum px-3 py-2 font-reading text-lg text-ink',
            'border-ink' => ! $error,
            'border-trail' => $error,
        ]) }}
    >

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-ink-soft">{{ $hint }}</p>
    @endif
    @if ($error)
        <p id="{{ $id }}-error" class="text-sm font-medium text-trail">{{ $error }}</p>
    @endif
</div>
