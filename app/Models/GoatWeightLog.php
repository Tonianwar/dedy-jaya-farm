<?php

namespace App\Models;

use App\Support\YouTube;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['goat_id', 'weighed_at', 'weight_kg', 'note', 'youtube_url'])]
class GoatWeightLog extends Model
{
    protected function casts(): array
    {
        return [
            'weighed_at' => 'date',
            'weight_kg' => 'decimal:2',
        ];
    }

    public function goat(): BelongsTo
    {
        return $this->belongsTo(Goat::class);
    }

    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        return YouTube::embed($this->youtube_url);
    }
}
