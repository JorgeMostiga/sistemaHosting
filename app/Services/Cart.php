<?php

namespace App\Services;

use App\Enums\BillingCycle;
use App\Enums\DomainAction;
use App\Enums\ProductType;
use App\Models\Product;
use App\Models\Tld;
use Illuminate\Contracts\Session\Session;
use InvalidArgumentException;

/**
 * Carrito en sesión (Fase 2). En sesión solo se guardan identificadores
 * (compatible con session.serialization=json); los precios SIEMPRE se
 * recalculan desde la BD al hidratar, y los refs inválidos se depuran solos.
 * El checkout (Fase 3) consumirá lines()/totals() dentro de DB::transaction.
 */
class Cart
{
    public const SESSION_KEY = 'cart.v1';

    public function __construct(private Session $session)
    {
    }

    /** Conteo barato para el badge del navbar (sin tocar la BD). */
    public function rawCount(): int
    {
        return count($this->raw());
    }

    public function addProduct(Product $product, BillingCycle $cycle, int $qty = 1): string
    {
        if (! $product->is_active) {
            throw new InvalidArgumentException('El producto no está disponible.');
        }

        $product->loadMissing('prices');

        if ($product->priceFor($cycle) === null) {
            throw new InvalidArgumentException('Ese ciclo de facturación no está disponible para este producto.');
        }

        $key = 'p:'.$product->id.':'.$cycle->value;
        $items = $this->raw();

        if ($product->type === ProductType::Systems) {
            $existing = (int) ($items[$key]['qty'] ?? 0);
            $qty = max(1, min(10, $existing + max(1, $qty)));
        } else {
            $qty = 1; // Infraestructura y proyectos: una unidad por ítem.
        }

        $items[$key] = [
            'kind' => 'product',
            'product_id' => $product->id,
            'cycle' => $cycle->value,
            'qty' => $qty,
        ];

        $this->save($items);

        return $key;
    }

    public function addDomain(string $label, Tld $tld, DomainAction $action = DomainAction::Register, int $years = 1): string
    {
        if (! $tld->is_active) {
            throw new InvalidArgumentException('La extensión no está disponible.');
        }

        if ($action === DomainAction::Renew) {
            throw new InvalidArgumentException('Las renovaciones se gestionan desde tu área de cliente.');
        }

        $years = max((int) $tld->min_years, min((int) $tld->max_years, max(1, $years)));
        $key = 'd:'.$label.':'.$tld->tld.':'.$action->value;
        $items = $this->raw();

        $items[$key] = [
            'kind' => 'domain',
            'label' => $label,
            'tld' => $tld->tld,
            'action' => $action->value,
            'years' => $years,
        ];

        $this->save($items);

        return $key;
    }

    public function update(string $key, ?BillingCycle $cycle = null, ?int $years = null, ?int $qty = null): bool
    {
        $items = $this->raw();

        if (! isset($items[$key])) {
            return false;
        }

        $item = $items[$key];

        if ($item['kind'] === 'product') {
            $product = Product::active()->with('prices')->find($item['product_id']);

            if (! $product) {
                unset($items[$key]);
                $this->save($items);

                return false;
            }

            $newCycle = $cycle ?? BillingCycle::from($item['cycle']);

            if ($product->priceFor($newCycle) === null) {
                throw new InvalidArgumentException('Ese ciclo no está disponible para este producto.');
            }

            $newQty = $product->type === ProductType::Systems
                ? max(1, min(10, $qty ?? (int) $item['qty']))
                : 1;

            $newKey = 'p:'.$product->id.':'.$newCycle->value;

            // Reconstruir preservando la posición del ítem (cambiar el ciclo no
            // debe reordenar el carrito ni mover la fila que el cliente está editando).
            $rebuilt = [];

            foreach ($items as $k => $it) {
                if ($k === $key) {
                    $rebuilt[$newKey] = [
                        'kind' => 'product',
                        'product_id' => $product->id,
                        'cycle' => $newCycle->value,
                        'qty' => $newQty,
                    ];
                } else {
                    $rebuilt[$k] = $it;
                }
            }

            $items = $rebuilt;
        } else {
            $tld = Tld::active()->where('tld', $item['tld'])->first();

            if (! $tld) {
                unset($items[$key]);
                $this->save($items);

                return false;
            }

            $items[$key]['years'] = max(
                (int) $tld->min_years,
                min((int) $tld->max_years, $years ?? (int) $item['years']),
            );
        }

        $this->save($items);

        return true;
    }

    public function remove(string $key): void
    {
        $items = $this->raw();
        unset($items[$key]);
        $this->save($items);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    /**
     * Líneas hidratadas con precios vigentes de BD.
     *
     * @return array<int, array<string, mixed>>
     */
    public function lines(): array
    {
        $items = $this->raw();

        if ($items === []) {
            return [];
        }

        $productIds = collect($items)->where('kind', 'product')->pluck('product_id')->unique()->values()->all();
        $products = Product::active()->with(['prices', 'category'])->whereIn('id', $productIds)->get()->keyBy('id');

        $tldNames = collect($items)->where('kind', 'domain')->pluck('tld')->unique()->values()->all();
        $tlds = Tld::active()->whereIn('tld', $tldNames)->get()->keyBy('tld');

        $lines = [];
        $changed = false;

        foreach ($items as $key => $item) {
            if (($item['kind'] ?? '') === 'product') {
                $product = $products->get($item['product_id'] ?? 0);
                $cycle = BillingCycle::tryFrom((string) ($item['cycle'] ?? ''));
                $price = ($product && $cycle) ? $product->priceFor($cycle) : null;

                if (! $product || ! $cycle || ! $price) {
                    unset($items[$key]);
                    $changed = true;
                    continue;
                }

                $qty = max(1, (int) ($item['qty'] ?? 1));
                $unit = (float) $price->price;
                $setup = (float) $price->setup_fee;

                $lines[] = [
                    'key' => $key,
                    'kind' => 'product',
                    'product' => $product,
                    'price' => $price,
                    'cycle' => $cycle,
                    'qty' => $qty,
                    'name' => $product->name,
                    'detail' => $cycle->label().($product->category ? ' · '.$product->category->name : ''),
                    'url' => route('product.show', $product->slug),
                    'unit' => $unit,
                    'setup' => $setup,
                    'total' => round($unit * $qty + $setup, 2),
                    'renewal' => $cycle->isRecurring() ? (float) $price->effectiveRenewalPrice() : null,
                    'cycles' => $product->prices->where('is_active', true)->pluck('cycle')->all(),
                ];
            } else {
                $tld = $tlds->get($item['tld'] ?? '');
                $action = DomainAction::tryFrom((string) ($item['action'] ?? ''));

                if (! $tld || ! $action || ! $this->validLabel((string) ($item['label'] ?? ''))) {
                    unset($items[$key]);
                    $changed = true;
                    continue;
                }

                $years = max((int) $tld->min_years, min((int) $tld->max_years, (int) ($item['years'] ?? 1)));
                $unit = (float) ($action === DomainAction::Transfer ? $tld->transfer_price : $tld->effectiveRegisterPrice());
                $domain = $item['label'].'.'.$tld->tld;

                $lines[] = [
                    'key' => $key,
                    'kind' => 'domain',
                    'tld' => $tld,
                    'action' => $action,
                    'label' => $item['label'],
                    'years' => $years,
                    'qty' => 1,
                    'name' => $domain,
                    'detail' => $action->label().' · '.$years.' '.($years === 1 ? 'año' : 'años'),
                    'url' => route('domains.index'),
                    'unit' => $unit,
                    'setup' => 0.0,
                    'total' => round($unit * $years, 2),
                    'renewal' => (float) $tld->renew_price,
                    'cycles' => [],
                ];
            }
        }

        if ($changed) {
            $this->save($items);
        }

        return $lines;
    }

    /** @return array{subtotal: float, setup: float, total: float, count: int} */
    public function totals(): array
    {
        $lines = $this->lines();
        $subtotal = 0.0;
        $setup = 0.0;

        foreach ($lines as $line) {
            $multiplier = $line['kind'] === 'domain' ? $line['years'] : $line['qty'];
            $subtotal += $line['unit'] * $multiplier;
            $setup += $line['setup'];
        }

        return [
            'subtotal' => round($subtotal, 2),
            'setup' => round($setup, 2),
            'total' => round($subtotal + $setup, 2),
            'count' => count($lines),
        ];
    }

    private function validLabel(string $label): bool
    {
        return (bool) preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $label);
    }

    /** @return array<string, array<string, mixed>> */
    private function raw(): array
    {
        return (array) $this->session->get(self::SESSION_KEY, []);
    }

    /** @param array<string, array<string, mixed>> $items */
    private function save(array $items): void
    {
        $this->session->put(self::SESSION_KEY, $items);
    }
}
