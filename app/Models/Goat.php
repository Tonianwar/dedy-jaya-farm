<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'tag_number',
    'slug',
    'name',
    'breed',
    'gender',
    'birth_date',
    'arrived_at',
    'price',
    'price_min',
    'price_max',
    'initial_weight_kg',
    'description',
    'photo_path',
    'status',
    'sold_at',
])]
class Goat extends Model
{
    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'arrived_at' => 'date',
            'sold_at' => 'datetime',
            'price' => 'integer',
            'price_min' => 'integer',
            'price_max' => 'integer',
            'initial_weight_kg' => 'decimal:2',
        ];
    }

    public function photos(): HasMany
    {
        return $this->hasMany(GoatPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(GoatBooking::class);
    }

    public function activeBooking(): HasOne
    {
        return $this->hasOne(GoatBooking::class)
            ->whereNull('cancelled_at')
            ->whereNull('converted_to_sale_at')
            ->latestOfMany('booked_at');
    }

    public function sale(): HasOne
    {
        return $this->hasOne(GoatSale::class);
    }

    public function weightLogs(): HasMany
    {
        return $this->hasMany(GoatWeightLog::class);
    }

    public function latestWeightLog(): HasOne
    {
        return $this->hasOne(GoatWeightLog::class)->latestOfMany('weighed_at');
    }

    public function healthRecords(): HasMany
    {
        return $this->hasMany(GoatHealthRecord::class);
    }

    public function currentTag(): HasOne
    {
        return $this->hasOne(GoatTag::class);
    }

    public function tagAssignments(): HasMany
    {
        return $this->hasMany(GoatTagAssignment::class);
    }

    public function getCurrentWeightAttribute(): ?string
    {
        return $this->latestWeightLog?->weight_kg ?? $this->initial_weight_kg;
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->name ?: 'Kambing '.$this->tag_number;
    }

    public function getPriceRangeLabelAttribute(): string
    {
        $minimum = $this->price_min ?? $this->price;
        $maximum = $this->price_max ?? $this->price;

        if ($minimum === null) {
            return 'Hubungi kami';
        }

        $minimumLabel = 'Rp '.number_format((int) $minimum, 0, ',', '.');

        return $maximum !== null && (int) $maximum !== (int) $minimum
            ? $minimumLabel.' – '.number_format((int) $maximum, 0, ',', '.')
            : $minimumLabel;
    }

    public function getAgeLabelAttribute(): ?string
    {
        if (! $this->birth_date) {
            return null;
        }

        $age = $this->birth_date->diff(now());
        $parts = [];

        if ($age->y > 0) {
            $parts[] = $age->y.' tahun';
        }

        if ($age->m > 0) {
            $parts[] = $age->m.' bulan';
        }

        return $parts === [] ? 'Kurang dari 1 bulan' : implode(' ', $parts);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        $galleryPhoto = $this->relationLoaded('photos')
            ? $this->getRelation('photos')->first()
            : $this->photos()->first();

        if ($galleryPhoto) {
            return $galleryPhoto->photo_url;
        }

        if (! $this->photo_path) {
            return null;
        }

        return str_starts_with($this->photo_path, 'images/')
            ? asset($this->photo_path)
            : asset('storage/'.$this->photo_path);
    }
}
