<?php

namespace App\Models;

use App\Enums\BillingCycle;
use App\Enums\ProductType;
use App\Enums\ProvisioningMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'category_id', 'type', 'name', 'slug', 'summary', 'description',
    'features', 'badge', 'provisioning_mode', 'is_active', 'is_featured', 'sort_order',
])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'provisioning_mode' => ProvisioningMode::class,
            'features' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(ProductPrice::class);
    }

    public function hostingPlan(): HasOne
    {
        return $this->hasOne(HostingPlan::class, 'product_id');
    }

    public function vpsPlan(): HasOne
    {
        return $this->hasOne(VpsPlan::class, 'product_id');
    }

    public function dedicatedServer(): HasOne
    {
        return $this->hasOne(DedicatedServer::class, 'product_id');
    }

    public function webdevPackage(): HasOne
    {
        return $this->hasOne(WebdevPackage::class, 'product_id');
    }

    public function softwareSystem(): HasOne
    {
        return $this->hasOne(SoftwareSystem::class, 'product_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SystemVersion::class)->orderByDesc('released_at');
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeOfType(Builder $query, ProductType $type): Builder
    {
        return $query->where('type', $type->value);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /** Precio activo para un ciclo de facturación concreto. */
    public function priceFor(BillingCycle $cycle): ?ProductPrice
    {
        return $this->prices
            ->where('is_active', true)
            ->firstWhere('cycle', $cycle);
    }

    /** Precio activo más bajo (para tarjetas "desde S/ ..."). */
    public function startingPrice(): ?ProductPrice
    {
        return $this->prices
            ->where('is_active', true)
            ->sortBy(fn (ProductPrice $price) => (float) $price->price)
            ->first();
    }

    /** Ficha técnica 1:1 según el tipo de producto. */
    public function detail(): ?Model
    {
        return match ($this->type) {
            ProductType::Hosting => $this->hostingPlan,
            ProductType::Vps => $this->vpsPlan,
            ProductType::Dedicated => $this->dedicatedServer,
            ProductType::WebDev => $this->webdevPackage,
            ProductType::Systems => $this->softwareSystem,
            ProductType::Domains => null,
        };
    }
}
