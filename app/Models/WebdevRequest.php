<?php

namespace App\Models;

use App\Enums\WebdevRequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'order_id', 'product_id', 'name', 'email', 'phone', 'company', 'project_type',
    'budget_range', 'deadline', 'description', 'status', 'quoted_amount', 'quoted_at',
    'admin_notes', 'ip_address',
])]
class WebdevRequest extends Model
{
    protected function casts(): array
    {
        return [
            'status' => WebdevRequestStatus::class,
            'quoted_amount' => 'decimal:2',
            'quoted_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopeStatus(Builder $query, WebdevRequestStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    /** Código de seguimiento legible para el cliente: WD-000001. */
    public function reference(): string
    {
        return 'WD-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT);
    }
}
