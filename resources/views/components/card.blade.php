@props(['eyebrow' => null, 'title' => null, 'subtitle' => null, 'legend' => null])

<article {{ $attributes->merge(['class' => 'flex flex-col gap-5 border-[1.5px] border-ink bg-vellum p-5 sm:flex-row']) }}>
    <div class="min-w-0 flex-1">
        @if ($eyebrow)
            <p class="font-data text-[13px] font-medium uppercase tracking-[0.14em] text-olive-text">{{ $eyebrow }}</p>
        @endif
        @if ($title)
            <h2 class="font-reading text-3xl font-medium leading-tight">{{ $title }}</h2>
        @endif
        @if ($subtitle)
            <p class="font-reading italic text-water-text">{{ $subtitle }}</p>
        @endif
        <div class="mt-3">{{ $slot }}</div>
    </div>
    @if ($legend)
        <div class="shrink-0 sm:w-44">{{ $legend }}</div>
    @endif
</article>
