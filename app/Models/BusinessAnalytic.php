<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('business_analytics')]
#[Fillable(['business_id', 'date', 'views_count', 'clicks_count', 'orders_count', 'revenue'])]
class BusinessAnalytic extends Model
{
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'views_count' => 'integer',
            'clicks_count' => 'integer',
            'orders_count' => 'integer',
            'revenue' => 'decimal:2',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}
