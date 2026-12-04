<?php

namespace App\Http\Controllers;

use App\Models\GoatTag;
use App\Models\LivestockTag;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PublicTagController extends Controller
{
    public function show(string $token): RedirectResponse|View
    {
        $cowTag = LivestockTag::query()->where('token', $token)->first();
        if ($cowTag) {
            return redirect()->route('cows.show', ['slug' => $cowTag->slug]);
        }

        $goatTag = GoatTag::query()->with('goat')->where('token', $token)->firstOrFail();
        if (! $goatTag->goat) {
            return view('public.goats.tags.unassigned', ['tag' => $goatTag]);
        }

        return redirect()->route('goats.show', ['slug' => $goatTag->goat->slug]);
    }
}
