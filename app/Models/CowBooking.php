<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'cow_id',
    'buyer_name',
    'buyer_address',
    'buyer_whatsapp',
    'down_payment',
    'booked_at',
    'cancelled_at',
    'converted_to_sale_at',
])]
class CowBooking extends Model
{
    protected function casts(): array
    {
        return [
            'down_payment' => 'integer',
            'booked_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'converted_to_sale_at' => 'datetime',
        ];
    }

    public function cow(): BelongsTo
    {
        return $this->belongsTo(Cow::class);
    }

    public function isActive(): bool
    {
        return $this->cancelled_at === null && $this->converted_to_sale_at === null;
    }
}
