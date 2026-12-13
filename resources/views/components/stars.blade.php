@props(['rating' => 0])

@php
    $rating = max(0, min(5, (float) $rating));
    $full = (int) floor($rating);
    $fraction = $rating - $full;
    $half = $fraction >= 0.25 && $fraction < 0.75;
    if ($fraction >= 0.75) { $full++; $half = false; }
@endphp

<span {{ $attributes->merge(['class' => 'hs-stars text-warning']) }} role="img" aria-label="{{ $rating }} de 5 estrellas">
    @for ($i = 1; $i <= 5; $i++)
        <i class="bi {{ $i <= $full ? 'bi-star-fill' : ($half && $i === $full + 1 ? 'bi-star-half' : 'bi-star') }}"></i>
    @endfor
</span>
