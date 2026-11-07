@props(['src' => null, 'name' => null, 'user' => null, 'size' => 'md'])

@php
    if ($user) {
        $name = $user->displayName();
        $src = match (true) {
            $user->isHidden() => asset('images/placeholder-avatar.svg'),
            $user->photo_path !== null => route('profile-photos.show', $user),
            default => null,
        };
    }

    $sizes = ['sm' => 'size-8 text-xs', 'md' => 'size-12 text-sm', 'lg' => 'size-24 text-2xl'];
    $sizeClasses = $sizes[$size] ?? $sizes['md'];
    $initials = collect(preg_split('/\s+/', trim($name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
@endphp

@if ($src)
    <img src="{{ $src }}" alt="{{ $name }}" {{ $attributes->merge(['class' => "$sizeClasses shrink-0 rounded-full border-[1.5px] border-ink object-cover"]) }}>
@else
    <span role="img" aria-label="{{ $name }}" {{ $attributes->merge(['class' => "$sizeClasses inline-flex shrink-0 items-center justify-center rounded-full border-[1.5px] border-ink bg-mist font-data font-semibold tracking-[0.14em] text-ink-soft"]) }}>{{ $initials }}</span>
@endif
