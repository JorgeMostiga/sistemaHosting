@extends('layouts.public')

@section('title', 'Mis datos · HostingStore')

@section('content')
<div class="container py-5" data-page="account-profile">
    <h1 class="h3 fw-bold mb-4">Mis datos</h1>
    @include('partials.account-nav')

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-gear me-2"></i>Datos de la cuenta</h2>
                    <form action="{{ route('account.profile.update') }}" method="POST">
                        @csrf
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="name" class="form-label">Nombre completo *</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Correo</label>
                                <input type="email" value="{{ $user->email }}" class="form-control" disabled>
                                <div class="form-text">El correo de acceso no se cambia desde aquí.</div>
                            </div>
                            <div class="col-md-6">
                                <label for="phone" class="form-label">Teléfono</label>
                                <input type="text" name="phone" id="phone" value="{{ old('phone', $user->phone) }}" class="form-control">
                            </div>
                            <div class="col-md-6">
                                <label for="company" class="form-label">Empresa</label>
                                <input type="text" name="company" id="company" value="{{ old('company', $user->company) }}" class="form-control">
                            </div>
                            <div class="col-md-4">
                                <label for="document_type" class="form-label">Documento</label>
                                <select name="document_type" id="document_type" class="form-select">
                                    <option value="">—</option>
                                    <option value="dni" @selected(old('document_type', $user->document_type) === 'dni')>DNI</option>
                                    <option value="ruc" @selected(old('document_type', $user->document_type) === 'ruc')>RUC</option>
                                    <option value="ce" @selected(old('document_type', $user->document_type) === 'ce')>C.E.</option>
                                    <option value="passport" @selected(old('document_type', $user->document_type) === 'passport')>Pasaporte</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label for="document_number" class="form-label">Nº de documento</label>
                                <input type="text" name="document_number" id="document_number" value="{{ old('document_number', $user->document_number) }}" class="form-control">
                            </div>
                            <div class="col-12">
                                <label for="address" class="form-label">Dirección</label>
                                <input type="text" name="address" id="address" value="{{ old('address', $user->address) }}" class="form-control">
                            </div>
                            <div class="col-md-7">
                                <label for="city" class="form-label">Ciudad</label>
                                <input type="text" name="city" id="city" value="{{ old('city', $user->city) }}" class="form-control">
                            </div>
                            <div class="col-md-5">
                                <label for="country" class="form-label">País *</label>
                                <select name="country" id="country" class="form-select">
                                    <option value="PE" @selected(old('country', $user->country) === 'PE')>Perú</option>
                                    <option value="CO" @selected(old('country', $user->country) === 'CO')>Colombia</option>
                                    <option value="EC" @selected(old('country', $user->country) === 'EC')>Ecuador</option>
                                    <option value="CL" @selected(old('country', $user->country) === 'CL')>Chile</option>
                                    <option value="MX" @selected(old('country', $user->country) === 'MX')>México</option>
                                    <option value="OT" @selected(old('country', $user->country) === 'OT')>Otro</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary fw-semibold mt-4"><i class="bi bi-save me-1"></i>Guardar datos</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-circle me-2"></i>Foto de perfil</h2>
                    <div class="d-flex align-items-start gap-3">
                        <span data-avatar-preview class="flex-shrink-0">
                            <x-avatar :user="$user" :size="88" />
                        </span>
                        <div class="flex-grow-1">
                            <form action="{{ route('account.avatar.update') }}" method="POST" enctype="multipart/form-data">
                                @csrf
                                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"
                                       class="form-control form-control-sm @error('avatar') is-invalid @enderror"
                                       data-avatar-input required>
                                @error('avatar')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                                <div class="form-text">JPG, PNG o WebP · máx. 2 MB · se recorta a cuadrado (256×256).</div>
                                <button type="submit" class="btn btn-primary btn-sm mt-2"><i class="bi bi-upload me-1"></i>Subir foto</button>
                            </form>
                            @if ($user->avatar_path)
                                <form action="{{ route('account.avatar.remove') }}" method="POST" class="mt-2" data-confirm="¿Quitar tu foto de perfil?">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i>Quitar foto</button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 fw-bold mb-3"><i class="bi bi-shield-lock me-2"></i>Cambiar contraseña</h2>
                    <form action="{{ route('account.password.update') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="current_password" class="form-label">Contraseña actual *</label>
                            <input type="password" name="current_password" id="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password">
                            @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Nueva contraseña *</label>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Mínimo 8 caracteres.</div>
                        </div>
                        <div class="mb-3">
                            <label for="password_confirmation" class="form-label">Repetir nueva contraseña *</label>
                            <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" required autocomplete="new-password">
                        </div>
                        <button type="submit" class="btn btn-outline-primary fw-semibold"><i class="bi bi-key me-1"></i>Actualizar contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
