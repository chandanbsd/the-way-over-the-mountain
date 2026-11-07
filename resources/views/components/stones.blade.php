@props(['taken', 'total'])

<span role="img" aria-label="{{ $taken }} of {{ $total }} taken" {{ $attributes->merge(['class' => 'inline-flex gap-1']) }}>
    @for ($i = 1; $i <= $total; $i++)
        <span
            data-stone="{{ $i <= $taken ? 'taken' : 'open' }}"
            aria-hidden="true"
            class="inline-block size-3.5 {{ $i <= $taken ? 'bg-ink' : 'bg-moss' }}"
            style="clip-path: polygon(10% 30%, 50% 0, 95% 25%, 100% 75%, 60% 100%, 5% 90%)"
        ></span>
    @endfor
</span>
