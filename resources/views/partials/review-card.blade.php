{{-- Tarjeta de reseña. Variables: $review, $limit (opcional, recorta el cuerpo). --}}
<div class="card border-0 shadow-sm h-100 review-card">
    <div class="card-body p-3 d-flex flex-column">
        <div class="d-flex align-items-center gap-2 mb-2">
            <x-avatar :user="$review->user" :size="42" />
            <div class="min-w-0">
                <div class="fw-semibold text-truncate">{{ $review->user?->name ?? 'Cliente' }}</div>
                <div class="small text-secondary">{{ $review->created_at->format('d/m/Y') }}</div>
            </div>
            @if ($review->is_featured)
                <span class="badge text-bg-warning ms-auto" title="Reseña destacada"><i class="bi bi-award"></i></span>
            @endif
        </div>
        <x-stars :rating="$review->rating" class="mb-1" />
        @if ($review->title)
            <div class="fw-bold small mb-1">{{ $review->title }}</div>
        @endif
        <p class="small text-secondary mb-2 flex-grow-1">
            {{ isset($limit) ? \Illuminate\Support\Str::limit($review->body, $limit) : $review->body }}
        </p>
        @if ($review->product)
            <a href="{{ route('product.show', $review->product->slug) }}" class="badge text-bg-light border text-decoration-none align-self-start">
                <i class="bi bi-box-seam me-1"></i>{{ $review->product->name }}
            </a>
        @else
            <span class="badge text-bg-light border align-self-start"><i class="bi bi-hdd-stack me-1"></i>HostingStore</span>
        @endif
    </div>
</div>
