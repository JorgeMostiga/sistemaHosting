# HostingStore

Plataforma tipo **DonWeb** para venta de **Hosting, Dominios, VPS y Servidores Dedicados**, ampliada con **Desarrollo Web** (paquetes y proyectos a medida) y **Sistemas ya hechos** (licenciamiento, demo y entrega). Construida en **Laravel 13 + MySQL**, pensada para desplegarse en **hosting compartido con panel Ferozo (sin SSH)** usando su integración **GIT con GitHub**.

---

## Stack y decisiones

| Componente | Decisión |
|---|---|
| Framework | Laravel 13 (PHP 8.3+) |
| Base de datos | MySQL 8 / MariaDB 10.6+ (`uhosting` en local) |
| Sesión / caché / colas | Driver `database` (sin Redis: compatible con hosting compartido) |
| Frontend | Vistas Blade + **Bootstrap 5 + Icons por CDN** (desde Fase 2). **Sin npm/Vite en el servidor**: el deploy no requiere compilar assets |
| Dinero | `decimal(10,2)`, moneda `PEN` (`SHOP_CURRENCY`), símbolo `S/` |
| Estados/tipos | Enums PHP respaldados (`app/Enums`) sobre columnas `string` (fáciles de extender) |
| Mantenimiento sin SSH | Ruta web idempotente `/setup` (local libre; producción con `SETUP_TOKEN`) |

## Fases

- [x] **Fase 1 — Catálogo unificado**: esquema MySQL, modelos Eloquent, enums y seeders de ejemplo (hosting, TLDs, VPS, dedicados, paquetes web, sistemas + versiones).
- [x] **Fase 2 — Landing pública + buscador de dominios** (disponibilidad simulada/configurable vía `DOMAIN_CHECK_MODE`) + comparativas de planes, carrito en sesión y cotización de desarrollo web (honeypot + throttle).
- [x] **Fase 3 — Órdenes y área de cliente**: checkout con `DB::transaction` (`pending → paid → provisioning → active → cancelled`), registro/login, pagos manuales (transferencia/Yape/Plin) con reporte de operación o modo simulado (`PAYMENTS_MODE`), aprovisionamiento automático/manual, licencias de sistemas y panel de servicios, dominios, sistemas, proyectos y órdenes.
- [x] **Fase 4 — Panel de administración** `/admin` (rol `admin`): dashboard, catálogo (productos + ficha 1:1 por tipo), precios/ciclos, categorías, TLDs, órdenes (confirmar pago manual → aprovisionar), servicios (activar/suspender/cancelar/renovar), solicitudes web (cotizar con monto), entregas de sistemas (licencia + descarga/credenciales) y **mantenimiento sin SSH** (`/admin/mantenimiento`: migrar, sembrar, cachés, smoke test).
- [x] **Extras — Dominios reales + comunidad**: verificación de dominios **en vivo** (RDAP de IANA + WHOIS socket para .pe), **reseñas de clientes** con moderación (máx. 8 en portada, todas en `/resenas`, gestión en `/admin/resenas`) y **foto de perfil** para cualquier usuario (recorte GD a WebP 256×256 en `public/uploads/avatars`, sin `storage:link`).

## Modelo de datos (Fase 1)

```
users                 (+ role admin|client, teléfono, empresa, documento, dirección)
categories            (árbol con parent_id; type = hosting|domains|vps|dedicated|web_dev|systems)
products              (núcleo común: categoría, type, slug único, features JSON, badge,
                       provisioning_mode auto|manual, activo/destacado, orden)
product_prices        (1 producto → N ciclos: monthly/quarterly/semiannual/annual/biennial/
                       triennial/one_time; price, setup_fee, renewal_price; único por ciclo+moneda)
hosting_plans         (1:1 con products: disco, transferencia, correos, BDs, dominios, SSL, panel, backups)
vps_plans             (1:1: vCPU, RAM, disco NVMe, TB transferencia, IPv4, virtualización, SOs JSON, root)
dedicated_servers     (1:1: CPU/hilos, RAM, storage JSON, RAID, uplink, tráfico, datacenter, stock, setup_days)
tlds                  (independiente: com/pe/com.pe/..., registro/renovación/transferencia por año,
                       promo con fecha límite, whois, destacado)
webdev_packages       (1:1: kind package|custom, páginas, semanas, revisiones, CMS/SEO, hosting bonificado)
software_systems      (1:1: versión, license_model one_time|subscription, license_scope, delivery
                       download|installation|saas, demo_url, soporte/updates, requisitos y módulos JSON)
system_versions       (historial de versiones por sistema, changelog, is_current)
webdev_requests       (Fase 2: cotizaciones de desarrollo web; paquete opcional, tipo/presupuesto/plazo,
                       status new|contacted|quoted|won|lost, notas admin, IP; referencia WD-000001;
                       Fase 3: + user_id y order_id; Fase 4: + quoted_amount/quoted_at para cotizar)
orders                (Fase 3: referencia HS-000001, status pending|paid|provisioning|active|cancelled,
                       subtotal/setup_total/total, datos de facturación, paid_at/cancelled_at)
order_items           (snapshot por ítem: kind product|domain, producto/TLD, ciclo, años, licencias,
                       unit_price/setup_fee/renewal_price/line_total, meta JSON con type/modo/delivery)
payments              (method transfer|yape|plin, status pending|confirmed|failed|refunded,
                       nº de operación reportado, reported_at/confirmed_at, confirmado por admin)
services              (instancias contratadas: kind hosting|vps|dedicated|domain|system|web_dev,
                       status pending|provisioning|active|suspended|expired|cancelled, ciclo, precio,
                       starts_at/expires_at, auto_renew, meta JSON; índice por usuario+kind+estado)
system_deliveries     (licencia única XXXX-XXXX-XXXX-XXXX, versión, nº licencias, delivery
                       download|installation|saas, status pending|delivered, download_url/access)
reviews               (extras: user_id + product_id nullable —reseña general o de producto—,
                       rating 1-5, title/body, status pending|approved|rejected, is_featured,
                       admin_note; unique(user_id, product_id); moderación admin)
users.avatar_path     (extras: ruta del avatar en public/uploads/avatars; null = iniciales)
```

## Rutas

| Ruta | Fase | Descripción |
|---|---|---|
| `GET /setup` | **1 ✔** | Instalador idempotente: `migrate --force` + seeders + smoke test. Local libre; producción `?token=SETUP_TOKEN`. `?smoke=1` re-verifica |
| `GET /` | **2 ✔** | Landing comercial con hero + buscador de dominios + secciones por vertical |
| `GET /hosting`, `/vps`, `/servidores-dedicados`, `/desarrollo-web`, `/sistemas` | **2 ✔** | Catálogo por vertical + comparativa de planes (toggle mensual/anual con ahorro) |
| `GET /dominios` + `GET /dominios/buscar` | **2 ✔** | Buscador de dominios (página y JSON en la misma ruta; disponibilidad simulada/configurable) |
| `GET /producto/{slug}` | **2 ✔** | Detalle con especificaciones, ciclos de precio y compra / cotización |
| `POST /desarrollo-web/cotizacion` | **2 ✔** | Solicitud de proyecto (FormRequest + honeypot + `throttle:6,1,cotizacion`) |
| `GET /carrito` + `POST /carrito/{agregar,actualizar,quitar,vaciar}` | **2 ✔** | Carrito en sesión (AJAX con fallback sin JS; precios recalculados desde BD) |
| `GET/POST /checkout` | **3 ✔** | Orden con `DB::transaction` (requiere sesión; invitados → login con intended) |
| `GET/POST /registro`, `/login` + `POST /logout` | **3 ✔** | Autenticación de clientes (throttle con prefijo propio) |
| `GET /mi-cuenta` | **3 ✔** | Resumen: servicios activos, dominios, sistemas, proyectos, órdenes por pagar y vencimientos |
| `GET /mi-cuenta/{servicios,dominios,sistemas,proyectos,datos}` | **3 ✔** | Área de cliente (sistemas con licencia/entrega; proyectos = cotizaciones vinculadas) |
| `POST /mi-cuenta/{datos,clave}` | **3 ✔** | Perfil y cambio de contraseña |
| `GET /mi-cuenta/ordenes` + `/ordenes/{ref}` | **3 ✔** | Historial y detalle (solo órdenes propias; ajenas → 404) |
| `POST /mi-cuenta/ordenes/{ref}/{reportar-pago,cancelar}` | **3 ✔** | Reporte de nº de operación y cancelación de pendientes |
| `GET /admin` | **4 ✔** | Dashboard: ingresos del mes, pendientes, vencimientos y solicitudes recientes |
| `GET /admin/productos` + `/crear` + `/{id}/editar` | **4 ✔** | CRUD de catálogo con ficha técnica por tipo (fieldset por tipo) |
| `POST /admin/productos[/{id}]` + `/{id}/{estado,eliminar}` | **4 ✔** | Alta/edición, activar/desactivar y borrado protegido (con contratos → desactivar) |
| `POST /admin/productos/{id}/precios[/{price}[/eliminar]]` | **4 ✔** | Precios por ciclo (único producto+ciclo+moneda) |
| `POST /admin/productos/{id}/versiones[/{version}/{actual,eliminar}]` | **4 ✔** | Historial de versiones de sistemas + versión vigente |
| `GET/POST /admin/categorias` | **4 ✔** | Categorías (árbol, tipo, icono) con borrado protegido |
| `GET/POST /admin/tlds` | **4 ✔** | Extensiones: registro/renovación/transferencia, promos, años, whois |
| `GET /admin/ordenes` + `/{ref}` | **4 ✔** | Órdenes con filtros; detalle con ítems, pagos y servicios |
| `POST /admin/ordenes/{ref}/{confirmar-pago,cancelar}` | **4 ✔** | Confirmar pago manual (aprovisiona) y cancelar pendientes |
| `GET /admin/servicios` + `/{id}` | **4 ✔** | Aprovisionamiento: filtros por tipo/estado/cliente |
| `POST /admin/servicios/{id}/{estado,renovar}` | **4 ✔** | Activar/suspender/cancelar (recalcula la orden) y renovar |
| `GET /admin/solicitudes-web` + `/{id}` + `POST /{id}` | **4 ✔** | Gestión comercial: estado, monto cotizado y notas |
| `GET /admin/entregas` + `/{id}` + `POST /{id}` | **4 ✔** | Entregar sistemas: versión, descarga, credenciales (activa el servicio) |
| `GET /admin/mantenimiento` + `POST .../{migrar,sembrar,limpiar,optimizar,smoke}` | **4 ✔** | Mantenimiento sin SSH para Ferozo |
| `GET /resenas` + `POST /resenas` | **Extras ✔** | Reseñas aprobadas (paginadas, resumen y distribución) + envío por clientes (auth, honeypot, `throttle:5,1,resenas`, moderación previa) |
| `POST /mi-cuenta/avatar` + `/avatar/eliminar` | **Extras ✔** | Foto de perfil: JPG/PNG/WebP ≤2 MB → recorte cuadrado 256×256 WebP (GD) en `public/uploads/avatars` |
| `GET /admin/resenas` + `POST .../{estado,destacar,eliminar}` | **Extras ✔** | Moderación: aprobar/rechazar con nota, destacar en portada, eliminar |

## Fase 2 en detalle

- **Buscador de dominios** (`App\Services\DomainAvailability`): normaliza la consulta (quita `https://`, `www.`, rutas; detecta el TLD si existe en el catálogo), y responde por TLD con precio de registro (promo vigente), renovación y transferencia. Modos en `config/catalog.php` → `domain_search.mode`: **`rdap` (default, verificación REAL)**, `simulated` (determinista por `crc32b`, demo sin red), `reserved` y `api` (registrador externo). La misma ruta `/dominios/buscar` sirve HTML (sin JS) y JSON (`Accept: application/json`, usado por el buscador en vivo).
- **Carrito** (`App\Services\Cart`, ligado a `session.store`): en sesión solo guarda identificadores (`cart.v1`, compatible con `session.serialization=json`); los precios se recalculan siempre desde la BD y los refs inválidos se depuran solos. Infraestructura/proyectos: 1 unidad; sistemas: hasta 10 licencias; dominios: 1–10 años según TLD. El checkout de Fase 3 consumirá `lines()`/`totals()`.
- **Cotización web** (`webdev_requests`): FormRequest con reglas en español, honeypot `website` (los bots reciben "éxito" sin guardar nada), throttle con prefijo propio y `DB::transaction`. El cliente recibe un código `WD-000001`. Preselección de paquete con `?paquete={slug}#cotizacion`.
- **Smoke test autónomo** (`App\Support\SmokeTest`): `/setup` lo ejecuta la primera vez (o con `?smoke=1`) y también desde `/admin/mantenimiento`: recorre las páginas públicas con requests internos del kernel, prueba el buscador JSON, el carrito con sesión en memoria, la cotización con rollback, **todo el flujo de la Fase 3** (registro/login con cookies + CSRF, checkout simulado y manual, licencias, reporte de pago, cancelación y aislamiento de órdenes) y **el panel admin de la Fase 4** (crear/editar producto, precios, TLD, confirmar pago, suspender/activar/renovar, cotizar, entregar, 403 de cliente); limpia sus sesiones y deja `storage/app/smoke-report.json`. Borra ese archivo para forzar re-verificación.
- **UI**: Bootstrap 5 + Icons por CDN, `public/css/site.css` y `public/js/site.js` (vanilla, sin build). Toggle mensual/anual con badge de ahorro, toasts y badge de carrito en vivo.

## Fase 3 en detalle

- **Checkout** (`App\Services\OrderService::place`): dentro de `DB::transaction` rehidrata el carrito (precios vigentes de BD), bloquea el stock de dedicados con `lockForUpdate`, rechaza dominios ya contratados en la plataforma, crea `orders` + `order_items` (snapshot de precios/ciclo/meta) + `payments`, reserva stock y vacía el carrito. La referencia `HS-000001` se fija tras el insert dentro de la misma transacción.
- **Pagos** (`config/catalog.php` → `payments`): `PAYMENTS_MODE=manual` (default, producción) deja la orden `pending` con los datos de cobro (cuentas BCP/BBVA, Yape, Plin configurables); el cliente reporta su nº de operación desde la orden y el admin confirmará en Fase 4. `PAYMENTS_MODE=simulated` (local/demo) confirma el pago al instante, como el buscador de dominios simulado. Sin pasarela aún (Niubiz/Culqi/MercadoPago quedan para después).
- **Aprovisionamiento** (`markPaid` → `provision`): por cada ítem se crea un `services`. Productos con `provisioning_mode=auto` → `active` con `starts_at`/`expires_at` según ciclo (`one_time` no vence); `manual` → `provisioning` (lo activa el equipo en Fase 4). Dominios: activos al instante en modo simulado; manuales si no. Sistemas: emiten **licencia única** y su `system_deliveries` (entrega pendiente hasta que el admin la complete). Paquetes web: crean un proyecto `webdev_requests` vinculado (estado `won`) y un servicio `web_dev` en aprovisionamiento. La orden queda `active` si todo se activó, si no `provisioning`.
- **Cancelación**: solo órdenes `pending`; devuelve el stock de dedicados y marca el pago `failed`.
- **Auth**: registro/login/logout manuales (sin Breeze/npm), `guest`/`auth` con redirecciones configuradas en `bootstrap/app.php` (invitados → `/login` con intended; autenticados → `/mi-cuenta`). Al iniciar sesión se vinculan las cotizaciones enviadas como visitante con el mismo correo. Contraseña hasheada (cast `hashed`), cambio de clave con `current_password`.
- **Área de cliente** `/mi-cuenta`: resumen con tarjetas y vencimientos a 30 días; servicios (specs del plan), dominios (vencimiento/renovación), sistemas (licencia copiable, versión, entrega/descarga), proyectos web (estado de la cotización) y órdenes (detalle con línea de estados, datos de pago, reporte y cancelación). Todo con Bootstrap 5, paginación Bootstrap y JS vanilla.
- **Datos demo**: `DemoOrderSeeder` deja al cliente demo con una orden activa (hosting + dominio + POS con licencia entregada) y un proyecto cotizado, para ver el área poblada. Es idempotente: no se duplica.

## Fase 4 en detalle

- **Acceso**: middleware `admin` (`App\Http\Middleware\EnsureAdmin`, alias en `bootstrap/app.php`) sobre el grupo `/admin` con `auth`: invitados → login; clientes autenticados → **403**. El navbar público muestra «Panel admin» solo a administradores. Cuenta demo: `admin@hostingstore.test` / `password`.
- **Catálogo** (`Admin\ProductController` + `ProductRequest`): el tipo se elige al crear y queda **bloqueado al editar** (la ficha 1:1 depende de él). La ficha técnica se edita en bloques por tipo (`fieldset` deshabilitados para los ocultos: sus campos no se envían). Listados (features, SOs, módulos, requisitos, stack) una por línea; discos de dedicados `tipo|GB|cantidad`. Recursos vacíos = ilimitado. Borrado protegido: si hay órdenes/servicios → desactivar. Precios por ciclo con `unique(product_id, cycle, currency)`; sistemas gestionan su historial de versiones (vigente se sincroniza con `software_systems.current_version`).
- **Órdenes** (`Admin\OrderController`): confirmar el pago manual usa `OrderService::markPaid` con `confirmed_by` del admin → aprovisiona (auto → activo, manual → provisioning) y emite licencias/proyectos. Cancelar pendientes devuelve stock. El detalle muestra la línea de estados, pagos con nº de operación reportado y los servicios con acceso directo a su gestión.
- **Aprovisionamiento** (`App\Services\ServiceManager`): cambiar estado con `lockForUpdate`; al **activar** completa `starts_at`/`expires_at` si faltan; al **cancelar un dedicado** libera su stock; un servicio cancelado es final. Cada cambio **recalcula el estado de la orden** (`OrderService::refreshOrderStatus`: todos activos → active; alguno en proceso → provisioning; todos cancelados → cancelled). **Renovar** extiende desde `max(hoy, vencimiento)` por el ciclo contratado (o años en dominios) y reactiva.
- **Solicitudes web** (`Admin\WebdevController`): estado new/contacted/quoted/won/lost + **monto cotizado** (`quoted_amount`/`quoted_at`, migración 19) + notas internas; enlaces a la orden/cuenta cuando el proyecto vino de un checkout.
- **Entregas** (`Admin\DeliveryController` + `ServiceManager::deliverSystem`): versión a entregar, URL de descarga y credenciales (`access` JSON: url/usuario/contraseña/notas). Al marcar **entregado**, si el servicio estaba en aprovisionamiento se activa solo. El cliente lo ve en «Mi cuenta → Sistemas».
- **Mantenimiento sin SSH** (`/admin/mantenimiento`): estado del entorno (PHP/Laravel/BD/modos), carpetas escribibles, cachés generadas y conteos; botones para `migrate --force`, `db:seed` idempotente, `optimize:clear`, `config/route/view:cache` y el **smoke test** completo, con la salida del comando en pantalla. Es el reemplazo de la consola en Ferozo tras cada deploy.
- **UI**: layout propio con sidebar (offcanvas en móvil), Bootstrap 5 + Icons por CDN, `public/css/admin.css` y reutilización de `site.js` (toasts, confirmaciones, copiar al portapapeles). Todo funciona sin build de npm.

## Extras en detalle (dominios reales, reseñas y avatares)

- **Dominios en vivo** (`DOMAIN_CHECK_MODE=rdap`): el buscador consulta el **bootstrap RDAP oficial de IANA** (`data.iana.org/rdap/dns.json`, cacheado 24 h) para ubicar el servidor RDAP de cada TLD (Verisign para .com/.net, Radix para .store/.online/.site, Google para .dev/.app, …). `200` = registrado (muestra la fecha de expiración si el registro la informa), `404` = libre. Los TLD **sin RDAP** (`.pe`, `.com.pe`, `.io`) se consultan por **WHOIS socket** (puerto 43, servidor configurable por TLD en la tabla `tlds` o `config/catalog.php`). Las consultas RDAP van **en paralelo** (`Http::pool`) y los resultados verificados se cachean 10 min (`DOMAIN_CHECK_CACHE`). Si la red falla o la respuesta es ambigua (403/429/timeout), la fila se muestra como **«estimado»** (`verified=false`) sin afirmarlo como real. En el checkout el registro sigue siendo un trámite del equipo: la verificación es de disponibilidad, no un registrador acreditado (para registro automático real se conecta una API de registrador en modo `api`).
- **Reseñas** (`reviews`): cualquier usuario autenticado puede reseñar la plataforma en general (1 por usuario) o un producto concreto (1 por usuario+producto, `unique` en BD + validación). Nacen `pending` y solo se publican tras moderación. Portada: **máx. 8** (destacadas primero, luego recientes) con promedio y total; `/resenas`: todas las aprobadas paginadas + resumen con distribución por estrellas + «Tus reseñas» con estado y nota del equipo. Formulario con selector de estrellas, honeypot y `throttle:5,1,resenas`. Moderación en `/admin/resenas`: aprobar/rechazar (con nota), destacar (solo aprobadas; rechazar quita el destacado) y eliminar; badge de pendientes en sidebar y dashboard. `ReviewSeeder` deja 8 clientes demo + 10 reseñas (8 aprobadas/3 destacadas, 1 pendiente, 1 rechazada).
- **Avatares** (`users.avatar_path`): subida desde «Mi cuenta → Mis datos» (JPG/PNG/WebP, ≤2 MB, mín. 80×80). Con GD se recorta a cuadrado centrado y se guarda como **WebP 256×256** en `public/uploads/avatars/` (sin GD: original validado). Se sirven directo por el navegador — **no requieren `storage:link`**, clave para Ferozo. Componente `<x-avatar>` con fallback de iniciales y color determinista; visible en navbar, panel admin, área de cliente y tarjetas de reseña. Vista previa instantánea con FileReader y borrado del archivo anterior al reemplazar/quitar.
- **Smoke test (Fase 5)**: además de las Fases 2-4, verifica el modo `rdap` con `Http::fake` (registrado con expiración, libre, búsqueda en lote y fallback «estimado» sin red), el flujo completo de reseñas (crear pendiente → duplicada rechazada → aprobar → visible en portada → destacar → rechazar → eliminar) y la subida/eliminación del avatar (limpia los archivos creados).

## Entorno local (XAMPP, Windows)

1. Crea la base de datos y el usuario en MySQL (phpMyAdmin): BD `uhosting`, usuario `uhosting` con todos los privilegios sobre esa BD.
2. Copia/ajusta `.env` (ya configurado para `uhosting`). Genera la clave si falta: `php artisan key:generate`.
3. Instala dependencias: `composer install`.
4. Migra y siembra (elige una opción):
   - **Opción A (recomendada):** abre `http://hosting-store.coms/setup` (vhost de XAMPP) o `http://localhost/HostingStore/public/setup`. Es idempotente: puedes repetirlo tras cada cambio de esquema; la primera vez (o con `?smoke=1`) ejecuta el smoke test de la Fase 2.
   - **Opción B:** `php artisan migrate --seed`.

Cuentas demo (clave `password` para ambas):

| Rol | Correo |
|---|---|
| Admin | `admin@hostingstore.test` |
| Cliente | `cliente@hostingstore.test` |

Los seeders son idempotentes (`updateOrCreate` por slug/tld/email) y corren dentro de una transacción: no duplican datos al re-ejecutarse.

## Despliegue en Ferozo (DonWeb) sin SSH — vía GitHub

Ferozo integra repositorios GIT desde **Mi Sitio Web → GIT** (repo público por HTTPS o privado con clave SSH de despliegue), con botón **Desplegar** y webhook para despliegue automático. Guía oficial: [Integrar un repositorio GIT con tu hosting](https://soporte.donweb.com/es/articles/15971370-web-hosting-y-wordpress-hosting-integrar-un-repositorio-git-con-tu-hosting).

### 1. Preparar el hosting
- **Mi Sitio Web → Configuración de PHP**: activa **PHP 8.3+** (requisito de Laravel 13).
- Crea la BD MySQL y su usuario desde el panel; anota host/nombre/usuario/clave.
- El directorio destino del clon **debe estar vacío** antes de integrar.

### 2. Clonar fuera del document root (recomendado)
En **Mi Sitio Web → GIT → Crear nuevo**:
- **Repositorio:** URL HTTPS de GitHub (o SSH con *Deploy key* si es privado: Ferozo genera la clave y la pegas en GitHub → Settings → Deploy keys).
- **Rama:** `main`.
- **Directorio:** `app` (hermana de `public_html`; así el código, `.env` y `storage` **nunca quedan expuestos en la web**).

### 3. Publicar solo `public/`
Con **Administrador de archivos**, copia el contenido de `app/public/` (`.htaccess`, `index.php`, `favicon.ico`, `robots.txt`, `css/`, `js/`, `uploads/`) a `public_html/` y edita `public_html/index.php` para apuntar al clon:

```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$appBase = __DIR__.'/../app'; // carpeta del repositorio clonado por Ferozo

if (file_exists($maintenance = $appBase.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appBase.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appBase.'/bootstrap/app.php';

$app->handleRequest(Request::capture());
```

### 4. `.env` de producción
Crea `app/.env` desde el Administrador de archivos (copia `.env.example`): `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tudominio.pe`, credenciales de la BD del panel, `APP_KEY` (copia la de local o genera una nueva con `php artisan key:generate --show` en local), `PAYMENTS_MODE=manual` (hasta integrar pasarela), `DOMAIN_CHECK_MODE=rdap` (verificación real de dominios; si tu plan bloquea salidas HTTP/whois, las filas se muestran como «estimado» y puedes volver a `simulated`) y un `SETUP_TOKEN` largo y aleatorio. Verifica que `public_html/uploads/avatars/` sea **escribible** (fotos de perfil).

### 5. Dependencias (Composer)
Revisa **Mostrar última salida de compilación** en la integración GIT: si la compilación ejecuta `composer install`, ya está. **Plan B** (si tu plan no lo ejecuta): sube la carpeta `vendor/` generada en local (`composer install --no-dev --optimize-autoloader`) por FTP/Administrador de archivos, o mantén una rama `deploy` con `vendor` versionado (`git add -f vendor`). No hay paso de npm: la UI usa CDN.

### 6. Migrar sin SSH
Abre **`https://tudominio.pe/setup?token=TU_SETUP_TOKEN`** una vez (y tras cada deploy que traiga migraciones). Ejecuta `migrate --force` + seeders idempotentes y muestra conteos. Luego **borra `SETUP_TOKEN`** del `.env` para deshabilitar la ruta: el mantenimiento rutinario pasa a **`/admin/mantenimiento`** con sesión de admin (migrar, sembrar, limpiar/optimizar cachés y smoke test).

### 7. Actualizaciones
- Manual: botón **Desplegar** en la integración GIT.
- Automático: copia el enlace de implementación de Ferozo y pégalo como **Webhook** en GitHub (Settings → Webhooks → Payload URL).
- Tras cada deploy: entra a **`/admin/mantenimiento`** → «Migrar» (si hubo cambios de esquema) → «Limpiar cachés» → (opcional) «Optimizar». El smoke test verifica las Fases 2-4 de punta a punta.

## `.gitignore` — qué se versiona y qué no

El `.gitignore` está listo para el flujo Ferozo/GitHub:

| Entrada | Motivo |
|---|---|
| `.env`, `.env.production`, `.env.local`, `.env.staging`, `.env.backup` | Credenciales jamás al repo; el `.env` de producción se crea a mano en el servidor |
| `/vendor`, `/node_modules` | Dependencias: Composer en la compilación (o plan B documentado); npm no se usa en el servidor |
| `/public/build`, `/public/hot`, `/public/storage`, `fonts-manifest.dev.json` | Artefactos de Vite/symlinks locales; la UI por CDN no los necesita |
| `/public/.user.ini` | Ajustes PHP del panel: no deben pisarse con el deploy |
| `/public/uploads` (vía su propio `.gitignore`) | La **estructura** viaja al repo (`uploads/.gitignore` + `avatars/.gitignore`); el **contenido** subido en producción (avatares) jamás se versiona ni se pisa |
| `/storage/*.key`, `*.log`, `/storage/pail` | Claves y logs locales (el resto de `storage/` se ignora vía sus propios `.gitignore`) |
| `*.zip`, `*.tar.gz`, `*.bak`, `/coverage` | Empaquetados/respaldos de despliegue manual y reportes de tests |
| `.idea`, `.vscode`, `.zed`, etc. | Configuración de editores |

Sí se versionan: `composer.json/lock`, migraciones, seeders, `config/`, `public/.htaccess`, `public/index.php` y los `.gitignore` internos de `storage/` (mantienen la estructura de carpetas requerida en el clon).

## Comandos útiles

```bash
php artisan migrate --seed        # esquema + datos demo (idempotente)
php artisan migrate:fresh --seed  # reconstruir desde cero (¡borra datos!)
php artisan test                  # suite de pruebas
php artisan optimize:clear        # limpiar cachés tras un deploy
```
