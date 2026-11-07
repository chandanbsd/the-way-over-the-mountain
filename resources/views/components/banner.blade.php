@props(['tone' => 'pending'])

@php
    $tones = [
        'unverified' => 'bg-sand border-contour',
        'pending' => 'bg-sand border-contour',
        'rejected' => 'bg-paper-deep border-trail',
        'blocked' => 'bg-paper-deep border-trail',
    ];
@endphp

<div role="status" {{ $attributes->merge(['class' => 'w-full border-b-[1.5px] px-6 py-3 text-center font-data text-[15px] font-medium uppercase tracking-[0.12em] '.($tones[$tone] ?? $tones['pending'])]) }}>
    {{ $slot }}
</div>
