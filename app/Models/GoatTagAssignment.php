<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['goat_tag_id', 'goat_id', 'assigned_at', 'released_at'])]
class GoatTagAssignment extends Model
{
    protected function casts(): array
    {
        return [
            'assigned_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function tag(): BelongsTo
    {
        return $this->belongsTo(GoatTag::class, 'goat_tag_id');
    }

    public function goat(): BelongsTo
    {
        return $this->belongsTo(Goat::class);
    }
}
