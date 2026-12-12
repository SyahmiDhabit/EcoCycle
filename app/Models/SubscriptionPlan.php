<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['code', 'name', 'monthly_price', 'monthly_post_limit', 'transaction_fee_rate'])]
class SubscriptionPlan extends Model
{
    protected $primaryKey = 'code';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['monthly_price' => 'decimal:2', 'monthly_post_limit' => 'integer', 'transaction_fee_rate' => 'decimal:2'];
    }
}
