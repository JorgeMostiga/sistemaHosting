@extends('layouts.public')

@section('title', 'Mis proyectos web · HostingStore')

@section('content')
<div class="container py-5" data-page="account-projects">
    <h1 class="h3 fw-bold mb-4">Mis proyectos de desarrollo web</h1>
    @include('partials.account-nav')

    @if ($projects->isEmpty())
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center p-5">
                <i class="bi bi-code-slash display-4 text-secondary"></i>
                <h2 class="h5 fw-bold mt-3">Aún no tienes proyectos web</h2>
                <p class="text-secondary">Contrata un paquete o cuéntanos tu idea y recibe una cotización.</p>
                <a href="{{ route('webdev.index') }}#cotizacion" class="btn btn-warning fw-semibold">Cotizar mi proyecto</a>
            </div>
        </div>
    @else
        <div class="row g-3">
            @foreach ($projects as $project)
                <div class="col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body p-4">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="small text-secondary font-monospace">{{ $project->reference() }}</div>
                                    <h2 class="h5 fw-bold mb-0">{{ $project->product?->name ?? 'Proyecto a medida' }}</h2>
                                </div>
                                <span class="badge {{ $project->status->badge() }}">{{ $project->status->label() }}</span>
                            </div>
                            <p class="small text-secondary mb-2">{{ \Illuminate\Support\Str::limit($project->description, 220) }}</p>
                            <div class="small text-secondary">
                                Solicitud: {{ $project->created_at->format('d/m/Y') }}
                                @if ($project->order)
                                    · Orden: <a href="{{ route('account.orders.show', $project->order->reference) }}" class="font-monospace">{{ $project->order->reference }}</a>
                                @endif
                            </div>
                            @if ($project->status === \App\Enums\WebdevRequestStatus::New)
                                <div class="alert alert-info small mt-3 mb-0"><i class="bi bi-clock me-1"></i>Un asesor te contactará en menos de 24 horas hábiles.</div>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
