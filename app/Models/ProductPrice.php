<?php

namespace App\Models;

use App\Enums\BillingCycle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'cycle', 'currency', 'price', 'setup_fee', 'renewal_price', 'is_active'])]
class ProductPrice extends Model
{
    protected function casts(): array
    {
        return [
            'cycle' => BillingCycle::class,
            'price' => 'decimal:2',
            'setup_fee' => 'decimal:2',
            'renewal_price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCycle(Builder $query, BillingCycle $cycle): Builder
    {
        return $query->where('cycle', $cycle->value);
    }

    /** Precio de renovación efectivo (si no hay específico, repite el de venta). */
    public function effectiveRenewalPrice(): string
    {
        return $this->renewal_price ?? $this->price;
    }
}
