/* ============================================================
   HostingStore · JS público (vanilla, sin build)
   - Carrito AJAX (formularios data-cart-form, también dinámicos)
   - Toggle de precios mensual/anual (data-price-scope)
   - Buscador de dominios en vivo (data-domain-form)
   ============================================================ */
(function () {
    'use strict';

    var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

    function toast(message, type) {
        var box = document.getElementById('hs-toasts');
        if (!box) { return; }
        var el = document.createElement('div');
        el.className = 'hs-toast' + (type === 'danger' ? ' danger' : '');
        el.textContent = message;
        box.appendChild(el);
        setTimeout(function () { el.remove(); }, 4000);
    }

    function updateBadges(count) {
        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = count;
            el.classList.toggle('d-none', count === 0);
        });
    }

    function postForm(url, formData) {
        return fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        }).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) {
                    var msg = data.message
                        || (data.errors ? Object.values(data.errors)[0][0] : 'Ocurrió un error. Intenta de nuevo.');
                    throw new Error(msg);
                }
                return data;
            });
        });
    }

    /* ---------- Carrito (delegado: sirve para filas renderizadas por JS) ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-cart-form]');
        if (!form) { return; }
        e.preventDefault();
        var btn = form.querySelector('[type="submit"]');
        if (btn) { btn.disabled = true; }
        postForm(form.action, new FormData(form)).then(function (data) {
            updateBadges(data.count);
            toast(data.message || 'Listo.');
            if (form.hasAttribute('data-reload')) {
                window.location.reload();
                return;
            }
            if (btn && form.dataset.addedLabel) {
                btn.innerHTML = '<i class="bi bi-check2"></i> ' + form.dataset.addedLabel;
            } else if (btn) {
                btn.disabled = false;
            }
        }).catch(function (err) {
            toast(err.message, 'danger');
            if (btn) { btn.disabled = false; }
        });
    });

    /* ---------- Toggle mensual/anual ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-cycle-toggle] [data-cycle]');
        if (!btn) { return; }
        var group = btn.closest('[data-cycle-toggle]');
        var scope = btn.closest('[data-price-scope]') || document;
        var cycle = btn.dataset.cycle; // monthly | annual
        var suffix = cycle === 'annual' ? '/año' : '/mes';

        group.querySelectorAll('[data-cycle]').forEach(function (b) {
            b.classList.toggle('active', b === btn);
        });
        scope.querySelectorAll('[data-price]').forEach(function (el) {
            var value = el.dataset[cycle];
            if (!value) { return; }
            var amount = el.querySelector('.amount');
            var suf = el.querySelector('.suffix');
            if (amount) { amount.textContent = value; }
            if (suf) { suf.textContent = suffix; }
        });
        scope.querySelectorAll('[data-savings]').forEach(function (el) {
            el.textContent = el.dataset[cycle] || '';
        });
        scope.querySelectorAll('[data-cycle-input]').forEach(function (input) {
            input.value = cycle;
        });
    });

    /* ---------- Elegir TLD desde la tabla de precios ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-tld-pick]');
        if (!btn) { return; }
        var form = document.querySelector('[data-domain-form]');
        if (!form) { return; }
        var select = form.querySelector('select[name="tld"]');
        var input = form.querySelector('input[name="q"]');
        if (select) { select.value = btn.dataset.tldPick; }
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (input) { input.focus(); }
    });

    /* ---------- Buscador de dominios en vivo ---------- */
    var searchForm = document.querySelector('[data-domain-form]');
    var resultsBox = document.getElementById('domain-results');

    function escapeHtml(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function rowHtml(row) {
        var available = !!row.available;
        var liveMode = row && (data_mode === 'rdap' || data_mode === 'api');
        var icon = available ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger';
        var sub = available
            ? 'Disponible · renueva a ' + escapeHtml(row.renew_formatted) + '/año'
            : 'No disponible para registro · puedes transferirlo'
                + (row.expires_at ? ' · expira el ' + escapeHtml(formatDate(row.expires_at)) : '');
        var badge = '';
        if (liveMode) {
            badge = row.verified
                ? ' <i class="bi bi-patch-check-fill text-primary ms-1" title="Verificado en vivo contra el registro oficial"></i>'
                : ' <span class="badge text-bg-secondary ms-1" title="El registro no pudo consultarse; resultado referencial">estimado</span>';
        }
        var price = available
            ? '<div class="fw-bold fs-5 text-primary">' + escapeHtml(row.register_formatted)
                + '<small class="fw-normal text-secondary">/1er año</small></div>'
                + (row.promo
                    ? '<div class="small"><s class="text-secondary">' + escapeHtml(row.register_original_formatted || '')
                        + '</s> <span class="badge text-bg-warning">Promo</span></div>'
                    : '')
            : '<div class="fw-semibold text-secondary">' + escapeHtml(row.transfer_formatted)
                + '<small class="fw-normal">/transfer</small></div>';
        var action = available ? 'register' : 'transfer';
        var btnClass = available ? 'btn-success' : 'btn-outline-secondary';
        var btnIcon = available ? 'bi-cart-plus' : 'bi-arrow-left-right';
        var btnText = available ? 'Agregar' : 'Transferir';
        var cartAction = escapeHtml(resultsBox.dataset.cartAction || '');

        return '<div class="domain-row ' + (available ? 'is-available' : 'is-taken') + '">'
            + '<div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">'
            + '<i class="bi ' + icon + ' fs-4"></i>'
            + '<div class="min-w-0"><div class="fw-bold font-monospace text-truncate">' + escapeHtml(row.domain) + badge + '</div>'
            + '<div class="small text-secondary">' + sub + '</div></div></div>'
            + '<div class="text-end">' + price + '</div>'
            + '<form action="' + cartAction + '" method="POST" data-cart-form data-added-label="Agregado" class="ms-2">'
            + '<input type="hidden" name="_token" value="' + escapeHtml(csrf) + '">'
            + '<input type="hidden" name="kind" value="domain">'
            + '<input type="hidden" name="label" value="' + escapeHtml(row.label) + '">'
            + '<input type="hidden" name="tld" value="' + escapeHtml(row.tld) + '">'
            + '<input type="hidden" name="action" value="' + action + '">'
            + '<input type="hidden" name="years" value="1">'
            + '<button type="submit" class="btn ' + btnClass + ' btn-sm px-3">'
            + '<i class="bi ' + btnIcon + ' me-1"></i>' + btnText + '</button></form></div>';
    }

    var data_mode = 'simulated';

    function formatDate(iso) {
        var parts = String(iso).slice(0, 10).split('-');
        return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : iso;
    }

    function renderResults(data) {
        if (!data.results || !data.results.length) {
            return '<div class="alert alert-warning mb-0">No hay extensiones activas para buscar.</div>';
        }
        data_mode = data.mode || 'simulated';
        var html = '<div class="d-grid gap-2">' + data.results.map(rowHtml).join('') + '</div>';
        if (data.mode === 'simulated') {
            html += '<p class="small text-secondary mt-2 mb-0"><i class="bi bi-info-circle me-1"></i>'
                + 'Disponibilidad simulada para la demo (configurable con <code>DOMAIN_CHECK_MODE</code>).</p>';
        } else if (data.mode === 'rdap' || data.mode === 'api') {
            html += '<p class="small text-secondary mt-2 mb-0"><i class="bi bi-patch-check me-1"></i>'
                + 'Consulta en vivo a los registros oficiales (RDAP/WHOIS). El registro del dominio se gestiona al procesar la orden.</p>';
        }
        return html;
    }

    if (searchForm && resultsBox) {
        searchForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = searchForm.querySelector('[type="submit"]');
            var original = btn ? btn.innerHTML : '';
            var params = new URLSearchParams(new FormData(searchForm));
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Buscando…';
            }
            fetch(searchForm.action + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) {
                    if (!res.ok) { throw new Error(data.message || 'No se pudo buscar el dominio.'); }
                    return data;
                });
            }).then(function (data) {
                resultsBox.innerHTML = renderResults(data);
                history.replaceState(null, '', searchForm.action + '?' + params.toString());
            }).catch(function (err) {
                toast(err.message, 'danger');
            }).finally(function () {
                if (btn) { btn.disabled = false; btn.innerHTML = original; }
            });
        });
    }

    /* ---------- Checkout: resaltar el método de pago elegido ---------- */
    document.addEventListener('change', function (e) {
        var radio = e.target.closest('input[name="payment_method"]');
        if (!radio) { return; }
        document.querySelectorAll('.pay-method').forEach(function (el) {
            var input = el.querySelector('input[name="payment_method"]');
            el.classList.toggle('is-selected', !!(input && input.checked));
        });
    });

    /* ---------- Copiar al portapapeles (licencias, CCI) ---------- */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-copy]');
        if (!btn) { return; }
        var text = btn.dataset.copy;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () { toast('Copiado: ' + text); });
        } else {
            window.prompt('Copia el valor:', text);
        }
    });

    /* ---------- Selector de estrellas (formulario de reseña) ---------- */
    function paintStars(picker, value) {
        picker.querySelectorAll('[data-star-input]').forEach(function (btn) {
            var n = parseInt(btn.dataset.starInput, 10);
            btn.querySelector('i').className = n <= value ? 'bi bi-star-fill' : 'bi bi-star';
        });
    }
    document.querySelectorAll('[data-stars-picker]').forEach(function (picker) {
        var input = picker.querySelector('input[name="rating"]');
        paintStars(picker, parseInt(input.value || '0', 10));
        picker.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-star-input]');
            if (!btn) { return; }
            input.value = btn.dataset.starInput;
            paintStars(picker, parseInt(input.value, 10));
        });
    });

    /* ---------- Vista previa del avatar antes de subirlo ---------- */
    document.addEventListener('change', function (e) {
        var input = e.target.closest('[data-avatar-input]');
        if (!input || !input.files || !input.files[0]) { return; }
        var wrap = document.querySelector('[data-avatar-preview]');
        if (!wrap || !window.FileReader) { return; }
        var reader = new FileReader();
        reader.onload = function (ev) {
            wrap.innerHTML = '<img src="' + ev.target.result + '" class="hs-avatar rounded-circle" '
                + 'style="width:88px;height:88px;object-fit:cover" alt="Vista previa">';
        };
        reader.readAsDataURL(input.files[0]);
    });

    /* ---------- Confirmación en formularios destructivos ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-confirm]');
        if (!form) { return; }
        if (!window.confirm(form.dataset.confirm)) { e.preventDefault(); }
    });

    /* ---------- Botón con estado de carga (checkout) ---------- */
    document.addEventListener('submit', function (e) {
        var form = e.target.closest('form[data-loading]');
        if (!form || e.defaultPrevented) { return; }
        if (form.checkValidity && !form.checkValidity()) { return; }
        var btn = form.querySelector('[type="submit"]');
        if (btn) {
            setTimeout(function () {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Procesando…';
            }, 0);
        }
    });
})();
