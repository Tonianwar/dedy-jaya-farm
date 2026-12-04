<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['goat_id', 'buyer_name', 'buyer_address', 'buyer_whatsapp', 'sale_amount', 'sold_at'])]
class GoatSale extends Model
{
    protected function casts(): array
    {
        return [
            'sale_amount' => 'integer',
            'sold_at' => 'datetime',
        ];
    }

    public function goat(): BelongsTo
    {
        return $this->belongsTo(Goat::class);
    }
}
