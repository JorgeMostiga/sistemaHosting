<?php

namespace App\Models;

use App\Enums\ReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Reseña de un cliente: general de la plataforma (product_id null) o de un
 * producto. Nace pendiente y solo se publica tras la moderación del admin.
 */
#[Fillable([
    'user_id', 'product_id', 'rating', 'title', 'body',
    'status', 'is_featured', 'admin_note',
])]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'status' => ReviewStatus::class,
            'rating' => 'integer',
            'is_featured' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', ReviewStatus::Approved->value);
    }

    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    public function scopeStatus(Builder $query, ReviewStatus $status): Builder
    {
        return $query->where('status', $status->value);
    }

    /** Resumen para portada y página de reseñas: total, promedio y distribución. */
    public static function summary(): array
    {
        $rows = static::approved()
            ->selectRaw('rating, COUNT(*) as total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $count = (int) $rows->sum();
        $avg = $count > 0
            ? round($rows->sum(fn ($total, $rating) => (int) $rating * (int) $total) / $count, 1)
            : 0.0;

        $dist = [];
        for ($i = 5; $i >= 1; $i--) {
            $dist[$i] = (int) ($rows[$i] ?? 0);
        }

        return ['count' => $count, 'avg' => (float) $avg, 'dist' => $dist];
    }
}
