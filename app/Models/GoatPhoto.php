<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['goat_id', 'photo_path', 'caption', 'sort_order'])]
class GoatPhoto extends Model
{
    public function goat(): BelongsTo
    {
        return $this->belongsTo(Goat::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        return asset('storage/'.$this->photo_path);
    }
}
