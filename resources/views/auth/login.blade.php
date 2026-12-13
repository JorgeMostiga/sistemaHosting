@extends('layouts.public')

@section('title', 'Iniciar sesión · HostingStore')

@section('content')
<div class="container py-5" data-page="login">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <h1 class="h4 fw-bold mb-1"><i class="bi bi-person-circle me-2"></i>Iniciar sesión</h1>
                    <p class="text-secondary small mb-4">Accede a tus servicios, dominios, sistemas y órdenes.</p>

                    <form action="{{ route('login') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Contraseña</label>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="form-check mb-4">
                            <input type="checkbox" name="remember" value="1" id="remember" class="form-check-input">
                            <label for="remember" class="form-check-label small">Recordarme en este equipo</label>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold"><i class="bi bi-box-arrow-in-right me-1"></i>Ingresar</button>
                    </form>

                    <hr class="my-4">
                    <p class="small mb-0 text-center">¿Aún no tienes cuenta?
                        <a href="{{ route('register') }}" class="fw-semibold">Crear cuenta gratis</a>
                    </p>
                </div>
            </div>
            @if (app()->environment('local'))
                <div class="alert alert-info small mt-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i><strong>Demo local:</strong>
                    <code>cliente@hostingstore.test</code> / <code>password</code>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
