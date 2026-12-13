<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'reference', 'status', 'currency', 'subtotal', 'setup_total', 'total',
    'billing_name', 'billing_email', 'billing_document', 'billing_phone',
    'billing_address', 'billing_city', 'billing_country', 'notes', 'paid_at', 'cancelled_at',
])]
class Order extends Model
{
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'setup_total' => 'decimal:2',
            'total' => 'decimal:2',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function scopeStatus(Builder $query, OrderStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    public function latestPayment(): ?Payment
    {
        return $this->payments->sortByDesc('id')->first();
    }

    public function isPending(): bool
    {
        return $this->status === OrderStatus::Pending;
    }

    /** Código legible: HS-000001 (se fija tras el insert, dentro de la transacción). */
    public function referenceCode(): string
    {
        return 'HS-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
