{{--
    A person's picture, or the first letter of their name when they have none.
    The caller's class sets the size and shape, so both forms look the same in place.

    <x-avatar :user="$user" class="md-avatar" />
    <x-avatar :user="$user" :fallback="$org->org_name" class="ob-avatar" />
--}}
@props(['user' => null, 'fallback' => null])
@php
    $letter = strtoupper(mb_substr((string) ($fallback ?? $user?->name ?? '?'), 0, 1));
    $src = $user?->avatarUrl();
@endphp
@if ($src)
    <img src="{{ $src }}" alt="" {{ $attributes->merge(['style' => 'object-fit: cover; padding: 0;']) }}>
@else
    <div {{ $attributes->merge(['aria-hidden' => 'true']) }}>{{ $letter }}</div>
@endif
