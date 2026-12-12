<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['business_id', 'item_id', 'original_item_id', 'published_at', 'grandfathered'])]
class MarketplacePublication extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'grandfathered' => 'boolean'];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(User::class, 'business_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }
}
