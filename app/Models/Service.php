<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\ServiceKind;
use App\Enums\ServiceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Servicio contratado (instancia): hosting, dominio, VPS, dedicado,
 * sistema licenciado o proyecto web. Se crea al confirmarse el pago.
 */
#[Fillable([
    'user_id', 'order_id', 'order_item_id', 'product_id', 'kind', 'name', 'domain_name',
    'status', 'cycle', 'years', 'qty', 'price', 'renewal_price',
    'starts_at', 'expires_at', 'auto_renew', 'meta',
])]
class Service extends Model
{
    protected function casts(): array
    {
        return [
            'kind' => ServiceKind::class,
            'status' => ServiceStatus::class,
            'cycle' => BillingCycle::class,
            'years' => 'integer',
            'qty' => 'integer',
            'price' => 'decimal:2',
            'renewal_price' => 'decimal:2',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'auto_renew' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(SystemDelivery::class);
    }

    public function scopeKind(Builder $query, ServiceKind $kind): Builder
    {
        return $query->where('kind', $kind->value);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', ServiceStatus::Active->value);
    }

    public function scopeExpiringWithin(Builder $query, int $days): Builder
    {
        return $query->active()
            ->whereNotNull('expires_at')
            ->whereBetween('expires_at', [now(), now()->addDays($days)]);
    }

    public function daysToExpire(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expires_at->startOfDay(), false);
    }

    public function isExpiringSoon(int $days = 30): bool
    {
        $remaining = $this->daysToExpire();

        return $remaining !== null && $remaining <= $days;
    }
}
