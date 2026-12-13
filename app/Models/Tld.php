<?php

namespace App\Models;

use App\Enums\TldCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'tld', 'category', 'min_years', 'max_years', 'register_price', 'renew_price',
    'transfer_price', 'currency', 'promo_register_price', 'promo_until',
    'whois_server', 'requires_documents', 'is_active', 'is_featured', 'sort_order',
])]
class Tld extends Model
{
    protected function casts(): array
    {
        return [
            'category' => TldCategory::class,
            'register_price' => 'decimal:2',
            'renew_price' => 'decimal:2',
            'transfer_price' => 'decimal:2',
            'promo_register_price' => 'decimal:2',
            'promo_until' => 'date',
            'requires_documents' => 'boolean',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('tld');
    }

    /** ".com", ".com.pe", etc. */
    public function withDot(): string
    {
        return '.'.$this->tld;
    }

    /** Precio de registro vigente considerando promoción con fecha límite. */
    public function effectiveRegisterPrice(): string
    {
        if ($this->promo_register_price !== null
            && ($this->promo_until === null || $this->promo_until->endOfDay()->isFuture())) {
            return $this->promo_register_price;
        }

        return $this->register_price;
    }

    public function hasActivePromo(): bool
    {
        return $this->effectiveRegisterPrice() !== $this->register_price;
    }
}
