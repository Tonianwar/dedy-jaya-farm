<?php

namespace App\Services;

use App\Models\Cow;
use App\Models\Goat;
use App\Models\GoatTag;
use App\Models\GoatTagAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GoatTagService
{
    public function assign(GoatTag $tag, Goat $goat): void
    {
        DB::transaction(function () use ($tag, $goat) {
            $tag = GoatTag::query()->lockForUpdate()->findOrFail($tag->id);
            $goat = Goat::query()->lockForUpdate()->findOrFail($goat->id);

            if ($goat->status !== 'available') {
                throw ValidationException::withMessages([
                    'tag_id' => 'QR hanya dapat dipasangkan ke kambing yang tersedia.',
                ]);
            }

            if ($tag->goat_id && $tag->goat_id !== $goat->id) {
                $previousGoat = Goat::query()->findOrFail($tag->goat_id);

                if ($previousGoat->status !== 'sold') {
                    throw ValidationException::withMessages([
                        'tag_id' => 'QR ini masih dipasang pada kambing yang belum terjual.',
                    ]);
                }

                $this->release($tag);
            }

            if ($tag->goat_id === $goat->id) {
                return;
            }

            $currentGoatTag = GoatTag::query()
                ->where('goat_id', $goat->id)
                ->lockForUpdate()
                ->first();

            if ($currentGoatTag) {
                $this->release($currentGoatTag);
            }

            $tag->update(['goat_id' => $goat->id]);
            $tag->assignments()->create([
                'goat_id' => $goat->id,
                'assigned_at' => now(),
            ]);
        });
    }

    public function releaseGoatTag(Goat $goat): void
    {
        DB::transaction(function () use ($goat) {
            $tag = GoatTag::query()
                ->where('goat_id', $goat->id)
                ->lockForUpdate()
                ->first();

            if ($tag) {
                $this->release($tag);
            }
        });
    }

    private function release(GoatTag $tag): void
    {
        $assignment = GoatTagAssignment::query()
            ->where('goat_tag_id', $tag->id)
            ->whereNull('released_at')
            ->latest('assigned_at')
            ->first();

        if ($assignment) {
            $goat = Goat::query()->lockForUpdate()->findOrFail($assignment->goat_id);

            if ($goat->status === 'sold') {
                $archiveNumber = $tag->assignments()->count();
                do {
                    $archiveSlug = $goat->slug.'-sold'.$archiveNumber;
                    $archiveNumber++;
                } while (
                    Goat::query()->where('slug', $archiveSlug)->whereKeyNot($goat->id)->exists()
                    || Cow::query()->where('slug', $archiveSlug)->exists()
                );

                $goat->update(['slug' => $archiveSlug]);
            }

            $assignment->update(['released_at' => now()]);
        }

        $tag->update(['goat_id' => null]);
    }
}
