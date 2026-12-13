<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\SoftwareDelivery;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'service_id', 'product_id', 'system_version_id', 'license_key', 'licenses',
    'delivery_method', 'status', 'download_url', 'access', 'delivered_at', 'notes',
])]
class SystemDelivery extends Model
{
    protected function casts(): array
    {
        return [
            'delivery_method' => SoftwareDelivery::class,
            'status' => DeliveryStatus::class,
            'licenses' => 'integer',
            'access' => 'array',
            'delivered_at' => 'datetime',
        ];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(SystemVersion::class, 'system_version_id');
    }

    public function scopeStatus(Builder $query, DeliveryStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    public function isDelivered(): bool
    {
        return $this->status === DeliveryStatus::Delivered;
    }
}
