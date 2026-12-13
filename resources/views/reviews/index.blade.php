@extends('layouts.public')

@section('title', 'Reseñas de clientes · HostingStore')
@section('meta_description', 'Opiniones reales de clientes de HostingStore: hosting, dominios, VPS, servidores dedicados y sistemas listos.')

@section('content')
<div class="container py-5" data-page="reviews">
    <div class="row g-4 align-items-center mb-4">
        <div class="col-lg-6">
            <span class="hs-overline">Opiniones de clientes</span>
            <h1 class="h3 fw-bold mb-2">Reseñas de quienes ya trabajan con nosotros</h1>
            <p class="text-secondary mb-0">Cada reseña es de un cliente registrado y se publica tras la revisión del equipo. ¿Ya usas HostingStore? <a href="#escribir">Cuéntanos tu experiencia</a>.</p>
        </div>
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="row g-3 align-items-center">
                        <div class="col-auto text-center">
                            <div class="display-5 fw-bold">{{ number_format($stats['avg'], 1) }}</div>
                            <x-stars :rating="$stats['avg']" />
                            <div class="small text-secondary mt-1">{{ $stats['count'] }} {{ $stats['count'] === 1 ? 'reseña' : 'reseñas' }}</div>
                        </div>
                        <div class="col">
                            @foreach ($stats['dist'] as $stars => $total)
                                @php $pct = $stats['count'] > 0 ? round($total / $stats['count'] * 100) : 0; @endphp
                                <div class="d-flex align-items-center gap-2 small">
                                    <span class="text-nowrap" style="width: 2.2rem;">{{ $stars }} <i class="bi bi-star-fill text-warning"></i></span>
                                    <div class="progress flex-grow-1" style="height: 8px;" role="progressbar" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100">
                                        <div class="progress-bar bg-warning" style="width: {{ $pct }}%"></div>
                                    </div>
                                    <span class="text-secondary" style="width: 2rem;">{{ $total }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @auth
        @if ($mine->isNotEmpty())
            <div class="card border-0 shadow-sm mb-4" id="mis-resenas">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-check me-2"></i>Tus reseñas</h2>
                    <div class="row g-3">
                        @foreach ($mine as $myReview)
                            <div class="col-md-6">
                                <div class="border rounded p-3 h-100">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <x-stars :rating="$myReview->rating" />
                                        <span class="badge {{ $myReview->status->badge() }}">{{ $myReview->status->label() }}</span>
                                    </div>
                                    <div class="small text-secondary mb-1">
                                        {{ $myReview->product?->name ?? 'Reseña general de HostingStore' }} · {{ $myReview->created_at->format('d/m/Y') }}
                                    </div>
                                    <p class="small mb-0">{{ \Illuminate\Support\Str::limit($myReview->body, 200) }}</p>
                                    @if ($myReview->status === \App\Enums\ReviewStatus::Rejected && $myReview->admin_note)
                                        <div class="alert alert-danger small mt-2 mb-0 py-2"><strong>Nota del equipo:</strong> {{ $myReview->admin_note }}</div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div class="card border-0 shadow-sm mb-5" id="escribir">
            <div class="card-body p-4">
                <h2 class="h5 fw-bold mb-1"><i class="bi bi-pencil-square me-2"></i>Escribe tu reseña</h2>
                <p class="small text-secondary mb-3">Se publicará tras una breve revisión del equipo (normalmente menos de 24 h).</p>
                <form action="{{ route('reviews.store') }}" method="POST" data-loading>
                    @csrf
                    {{-- Honeypot: invisible para personas, irresistible para bots. --}}
                    <div class="d-none" aria-hidden="true">
                        <label>No llenar este campo<input type="text" name="website" value="" tabindex="-1" autocomplete="off"></label>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Calificación *</label>
                            <div class="hs-stars-picker fs-4" data-stars-picker>
                                <input type="hidden" name="rating" value="{{ old('rating', 5) }}">
                                @for ($i = 1; $i <= 5; $i++)
                                    <button type="button" class="btn btn-link p-0 text-warning" data-star-input="{{ $i }}" aria-label="{{ $i }} estrellas">
                                        <i class="bi bi-star-fill"></i>
                                    </button>
                                @endfor
                            </div>
                            @error('rating')<div class="text-danger small">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-md-8">
                            <label for="product_id" class="form-label">¿Qué quieres reseñar?</label>
                            <select name="product_id" id="product_id" class="form-select @error('product_id') is-invalid @enderror">
                                <option value="">HostingStore en general</option>
                                @foreach ($products as $productOption)
                                    <option value="{{ $productOption->id }}" @selected((string) old('product_id') === (string) $productOption->id)>{{ $productOption->name }}</option>
                                @endforeach
                            </select>
                            @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="title" class="form-label">Título (opcional)</label>
                            <input type="text" name="title" id="title" value="{{ old('title') }}" maxlength="120" class="form-control @error('title') is-invalid @enderror" placeholder="Ej.: Migración sin cortes y soporte rápido">
                            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            <label for="body" class="form-label">Tu experiencia *</label>
                            <textarea name="body" id="body" rows="4" minlength="20" maxlength="1200" class="form-control @error('body') is-invalid @enderror" required placeholder="Cuéntanos qué contrataste, cómo fue la contratación y qué tal el soporte (mínimo 20 caracteres).">{{ old('body') }}</textarea>
                            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning fw-semibold mt-3 px-4"><i class="bi bi-send me-1"></i>Enviar reseña</button>
                </form>
            </div>
        </div>
    @else
        <div class="alert alert-primary d-flex flex-wrap align-items-center gap-2 mb-5" id="escribir">
            <i class="bi bi-info-circle fs-5"></i>
            <span class="flex-grow-1">¿Eres cliente? Inicia sesión para dejar tu reseña.</span>
            <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Ingresar</a>
            <a href="{{ route('register') }}" class="btn btn-outline-primary btn-sm">Crear cuenta</a>
        </div>
    @endauth

    @if ($reviews->isEmpty())
        <div class="text-center text-secondary py-5">
            <i class="bi bi-chat-square-heart fs-1 d-block mb-2"></i>
            <p class="mb-0">Todavía no hay reseñas publicadas. ¡Sé el primero en compartir tu experiencia!</p>
        </div>
    @else
        <div class="row g-3">
            @foreach ($reviews as $review)
                <div class="col-md-6 col-lg-4">
                    @include('partials.review-card', ['review' => $review])
                </div>
            @endforeach
        </div>
        <div class="mt-4">{{ $reviews->links() }}</div>
    @endif
</div>
@endsection
