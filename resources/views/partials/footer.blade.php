<footer class="hs-footer mt-5">
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 fw-bold fs-5 text-white mb-2">
                    <span class="brand-mark"><i class="bi bi-hdd-stack-fill"></i></span>
                    <span>Hosting<span class="text-warning">Store</span></span>
                </div>
                <p class="small mb-2">Infraestructura y software para tu negocio: hosting, dominios, VPS, servidores dedicados, desarrollo web y sistemas listos.</p>
                <p class="small mb-0"><i class="bi bi-geo-alt me-1"></i>Lima, Perú · <i class="bi bi-envelope ms-2 me-1"></i>ventas@hostingstore.test</p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white mb-3">Infraestructura</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('hosting.index') }}">Hosting</a></li>
                    <li><a href="{{ route('vps.index') }}">VPS</a></li>
                    <li><a href="{{ route('dedicated.index') }}">Servidores Dedicados</a></li>
                    <li><a href="{{ route('domains.index') }}">Dominios</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="text-white mb-3">Software</h6>
                <ul class="list-unstyled small d-grid gap-2">
                    <li><a href="{{ route('webdev.index') }}">Desarrollo Web</a></li>
                    <li><a href="{{ route('systems.index') }}">Sistemas listos</a></li>
                    <li><a href="{{ route('webdev.index') }}#cotizacion">Cotizar proyecto</a></li>
                    <li><a href="{{ route('reviews.index') }}">Reseñas de clientes</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="text-white mb-3">Pagos y garantías</h6>
                <p class="small mb-2"><i class="bi bi-credit-card me-1"></i>Visa · Mastercard · Yape · Plin · Transferencia</p>
                <p class="small mb-2"><i class="bi bi-shield-check me-1"></i>SSL gratis · Backups diarios · Migración asistida</p>
                <p class="small mb-0"><i class="bi bi-headset me-1"></i>Soporte por WhatsApp y tickets</p>
            </div>
        </div>
        <hr class="border-secondary my-4">
        <div class="d-flex flex-wrap justify-content-between small">
            <span>© {{ date('Y') }} HostingStore. Precios en soles (PEN).</span>
            @if (config('catalog.domain_search.mode') === 'simulated')
                <span class="text-warning"><i class="bi bi-info-circle me-1"></i>Entorno demo: disponibilidad de dominios simulada.</span>
            @endif
        </div>
    </div>
</footer>
