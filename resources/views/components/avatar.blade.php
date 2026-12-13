@props(['user' => null, 'size' => 40])

@if ($user?->avatarUrl())
    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" width="{{ $size }}" height="{{ $size }}"
         {{ $attributes->merge(['class' => 'hs-avatar rounded-circle']) }}
         style="width: {{ $size }}px; height: {{ $size }}px; object-fit: cover;" loading="lazy">
@else
    <span {{ $attributes->merge(['class' => 'hs-avatar hs-avatar-initial rounded-circle d-inline-flex align-items-center justify-content-center fw-bold text-white']) }}
          style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ max(11, (int) round($size * 0.42)) }}px; background: hsl({{ $user?->avatarHue() ?? 210 }}, 55%, 45%);"
          aria-hidden="true">{{ $user?->avatarInitial() ?? '?' }}</span>
@endif
