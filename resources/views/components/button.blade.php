@props(['variant' => 'primary', 'href' => null])

@php
    $base = 'inline-flex items-center justify-center border-[1.5px] border-ink px-5 py-2.5 font-data text-[15px] font-semibold uppercase tracking-[0.14em] no-underline';

    $variants = [
        'primary' => 'bg-trail text-[#FFF8EF] shadow-stamp active:translate-x-[3px] active:translate-y-[3px] active:shadow-none',
        'ghost' => 'bg-transparent text-ink',
        'destructive' => 'bg-transparent text-trail',
    ];

    $classes = $base.' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
