<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Table('midtrans_payments')]
#[Fillable([
    'order_id',
    'midtrans_order_id',
    'snap_token',
    'transaction_id',
    'payment_type',
    'pdf_url',
    'gross_amount',
    'transaction_status',
    'raw_response',
])]
class MidtransPayment extends Model
{
    protected function casts(): array
    {
        return [
            'gross_amount' => 'decimal:2',
            'raw_response' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
