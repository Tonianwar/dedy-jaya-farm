<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'token', 'goat_id'])]
class GoatTag extends Model
{
    public function goat(): BelongsTo
    {
        return $this->belongsTo(Goat::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(GoatTagAssignment::class);
    }
}
