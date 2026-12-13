<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HostingStore · Hosting, Dominios, VPS y Sistemas')</title>
    <meta name="description" content="@yield('meta_description', 'Hosting, dominios, VPS, servidores dedicados, desarrollo web y sistemas listos para tu negocio en Perú.')">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/site.css') }}" rel="stylesheet">
</head>
<body>
    @include('partials.navbar')

    <main>
        @include('partials.flash')
        @yield('content')
    </main>

    @include('partials.footer')

    <div class="hs-toasts" id="hs-toasts" aria-live="polite"></div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/site.js') }}"></script>
    @stack('scripts')
</body>
</html>
