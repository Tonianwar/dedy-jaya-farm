<?php

namespace App\Models;

use App\Support\YouTube;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['goat_id', 'recorded_at', 'category', 'title', 'description', 'youtube_url'])]
class GoatHealthRecord extends Model
{
    protected function casts(): array
    {
        return ['recorded_at' => 'date'];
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
