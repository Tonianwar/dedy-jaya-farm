<?php

namespace App\Support;

use App\Models\Goat;
use App\Models\GoatTag;
use App\Models\SiteSetting;

class GoatPublicUrl
{
    public static function for(Goat $goat): string
    {
        $baseUrl = SiteSetting::get('public_url', config('app.url'));

        return rtrim((string) $baseUrl, '/').route('goats.show', ['slug' => $goat->slug], false);
    }

    public static function forTag(GoatTag $tag): string
    {
        $baseUrl = SiteSetting::get('public_url', config('app.url'));

        return rtrim((string) $baseUrl, '/').route('tags.show', ['token' => $tag->token], false);
    }
}
