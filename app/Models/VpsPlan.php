<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id', 'vcpu', 'ram_gb', 'disk_gb', 'disk_type', 'bandwidth_tb',
    'ipv4_addresses', 'virtualization', 'os_options', 'root_access', 'managed', 'location',
])]
class VpsPlan extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'ram_gb' => 'decimal:1',
            'bandwidth_tb' => 'decimal:2',
            'os_options' => 'array',
            'root_access' => 'boolean',
            'managed' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
