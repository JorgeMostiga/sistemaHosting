<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'product_id', 'kind', 'pages_included', 'estimated_weeks', 'revisions',
    'support_months', 'cms_included', 'seo_basic', 'hosting_months',
    'tech_stack', 'scope_notes',
])]
class WebdevPackage extends Model
{
    protected $primaryKey = 'product_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected function casts(): array
    {
        return [
            'cms_included' => 'boolean',
            'seo_basic' => 'boolean',
            'tech_stack' => 'array',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    /** Los "custom" no tienen precio fijo: van por cotización. */
    public function isCustom(): bool
    {
        return $this->kind === 'custom';
    }
}
