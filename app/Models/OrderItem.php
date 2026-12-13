<?php

namespace App\Models;

use App\Enums\BillingCycle;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'kind', 'product_id', 'tld_id', 'name', 'description', 'cycle',
    'years', 'qty', 'unit_price', 'setup_fee', 'renewal_price', 'line_total', 'meta',
])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'cycle' => BillingCycle::class,
            'years' => 'integer',
            'qty' => 'integer',
            'unit_price' => 'decimal:2',
            'setup_fee' => 'decimal:2',
            'renewal_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function tld(): BelongsTo
    {
        return $this->belongsTo(Tld::class);
    }

    public function isDomain(): bool
    {
        return $this->kind === 'domain';
    }
}
