<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cow_id', 'photo_path', 'caption', 'sort_order'])]
class CowPhoto extends Model
{
    public function cow(): BelongsTo
    {
        return $this->belongsTo(Cow::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        return asset('storage/'.$this->photo_path);
    }
}
