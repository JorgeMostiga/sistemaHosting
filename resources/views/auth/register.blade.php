@extends('layouts.public')

@section('title', 'Crear cuenta · HostingStore')

@section('content')
<div class="container py-5" data-page="register">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4 p-lg-5">
                    <h1 class="h4 fw-bold mb-1"><i class="bi bi-person-plus me-2"></i>Crea tu cuenta</h1>
                    <p class="text-secondary small mb-4">Contrata hosting, dominios, VPS y sistemas, y gestiona todo desde tu área de cliente.</p>

                    <form action="{{ route('register') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="name" class="form-label">Nombre completo *</label>
                            <input type="text" name="name" id="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Correo electrónico *</label>
                            <input type="email" name="email" id="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="password" class="form-label">Contraseña *</label>
                                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                <div class="form-text">Mínimo 8 caracteres.</div>
                            </div>
                            <div class="col-sm-6">
                                <label for="password_confirmation" class="form-label">Repetir contraseña *</label>
                                <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required autocomplete="new-password">
                            </div>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-sm-4">
                                <label for="phone" class="form-label">Teléfono</label>
                                <input type="text" name="phone" id="phone" value="{{ old('phone') }}" class="form-control" autocomplete="tel">
                            </div>
                            <div class="col-sm-3">
                                <label for="document_type" class="form-label">Documento</label>
                                <select name="document_type" id="document_type" class="form-select">
                                    <option value="">—</option>
                                    <option value="dni" @selected(old('document_type') === 'dni')>DNI</option>
                                    <option value="ruc" @selected(old('document_type') === 'ruc')>RUC</option>
                                    <option value="ce" @selected(old('document_type') === 'ce')>C.E.</option>
                                    <option value="passport" @selected(old('document_type') === 'passport')>Pasaporte</option>
                                </select>
                            </div>
                            <div class="col-sm-5">
                                <label for="document_number" class="form-label">Nº de documento</label>
                                <input type="text" name="document_number" id="document_number" value="{{ old('document_number') }}" class="form-control @error('document_number') is-invalid @enderror">
                                @error('document_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <div class="form-check mb-4">
                            <input type="checkbox" name="terms" value="1" id="terms" class="form-check-input @error('terms') is-invalid @enderror" @checked(old('terms'))>
                            <label for="terms" class="form-check-label small">Acepto los términos del servicio y la política de privacidad. *</label>
                            @error('terms')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <button type="submit" class="btn btn-primary w-100 fw-semibold"><i class="bi bi-rocket-takeoff me-1"></i>Crear mi cuenta</button>
                    </form>

                    <hr class="my-4">
                    <p class="small mb-0 text-center">¿Ya tienes cuenta?
                        <a href="{{ route('login') }}" class="fw-semibold">Iniciar sesión</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
