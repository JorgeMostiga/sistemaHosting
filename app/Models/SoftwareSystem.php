<?php

namespace App\Models;

use App\Enums\LicenseModel;
use App\Enums\LicenseScope;
use App\Enums\SoftwareDelivery;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'product_id', 'current_version', 'license_model', 'license_scope', 'delivery',
    'demo_url', 'installation_included', 'support_months', 'updates_months',
    'requirements', 'modules', 'screenshots',
])]
class SoftwareSystem extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'license_model' => LicenseModel::class,
            'license_scope' => LicenseScope::class,
            'delivery' => SoftwareDelivery::class,
            'installation_included' => 'boolean',
            'requirements' => 'array',
            'modules' => 'array',
            'screenshots' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(SystemVersion::class, 'product_id', 'product_id')
            ->orderByDesc('released_at');
    }

    public function currentRelease(): ?SystemVersion
    {
        return $this->versions->firstWhere('is_current', true);
    }
}
