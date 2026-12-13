<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id', 'cpu_model', 'cpu_cores', 'cpu_threads', 'ram_gb', 'ram_type',
    'storage', 'raid', 'uplink_mbps', 'traffic_tb', 'ipv4_addresses',
    'datacenter', 'location', 'setup_days', 'stock', 'managed',
])]
class DedicatedServer extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'storage' => 'array',
            'traffic_tb' => 'decimal:2',
            'managed' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function inStock(): bool
    {
        return $this->stock === null || $this->stock > 0;
    }
}
