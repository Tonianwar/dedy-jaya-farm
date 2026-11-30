<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cow_id', 'buyer_name', 'buyer_address', 'buyer_whatsapp', 'sale_amount', 'sold_at'])]
class CowSale extends Model
{
    protected function casts(): array
    {
        return [
            'sale_amount' => 'integer',
            'sold_at' => 'datetime',
        ];
    }

    public function cow(): BelongsTo
    {
        return $this->belongsTo(Cow::class);
    }
}
