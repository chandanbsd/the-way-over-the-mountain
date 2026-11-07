@props(['heading'])

<div {{ $attributes->merge(['class' => 'border border-ink bg-vellum p-3 font-data text-[13px] font-medium uppercase tracking-[0.14em]']) }}>
    <p class="mb-1 text-olive-text">{{ $heading }}</p>
    <div>{{ $slot }}</div>
</div>
