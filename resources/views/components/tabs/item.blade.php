@props(['href', 'active' => false])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'pb-2 font-data text-[15px] font-semibold uppercase tracking-[0.14em] no-underline',
        'border-b-[3px] border-dashed border-trail text-ink' => $active,
        'text-ink-soft' => ! $active,
    ]) }}
>{{ $slot }}</a>
