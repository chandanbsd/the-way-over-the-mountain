@props(['tone' => 'sand'])

@php
    $tones = ['sand' => 'bg-sand', 'woodland' => 'bg-woodland'];
@endphp

<span {{ $attributes->merge(['class' => 'inline-block border border-ink px-2 py-0.5 font-data text-xs font-semibold uppercase tracking-[0.14em] '.($tones[$tone] ?? $tones['sand'])]) }}>{{ $slot }}</span>
