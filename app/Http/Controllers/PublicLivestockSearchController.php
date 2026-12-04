<?php

namespace App\Http\Controllers;

use App\Models\Cow;
use App\Models\Goat;
use App\Support\LivestockSearchQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicLivestockSearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:100'],
        ]);
        $query = trim($validated['q']);
        $search = LivestockSearchQuery::parse($query);

        $cows = $search['species'] === 'goat'
            ? collect()
            : Cow::query()
                ->where('status', 'available')
                ->with(['latestWeightLog', 'currentTag', 'photos'])
                ->when($search['terms'] !== '', fn ($builder) => $builder->where(fn ($builder) => $builder
                    ->where('tag_number', 'like', '%'.$search['terms'].'%')
                    ->orWhere('name', 'like', '%'.$search['terms'].'%')
                    ->orWhere('breed', 'like', '%'.$search['terms'].'%')))
                ->when($search['min'] !== null, fn ($builder) => $builder
                    ->whereRaw('COALESCE(price_min, price) IS NOT NULL')
                    ->whereRaw('COALESCE(price_max, price_min, price) IS NOT NULL')
                    ->whereRaw('COALESCE(price_min, price) <= ?', [$search['max']])
                    ->whereRaw('COALESCE(price_max, price_min, price) >= ?', [$search['min']]))
                ->latest('id')
                ->get();

        $goats = $search['species'] === 'cow'
            ? collect()
            : Goat::query()
                ->where('status', 'available')
                ->with(['latestWeightLog', 'currentTag', 'photos'])
                ->when($search['terms'] !== '', fn ($builder) => $builder->where(fn ($builder) => $builder
                    ->where('tag_number', 'like', '%'.$search['terms'].'%')
                    ->orWhere('name', 'like', '%'.$search['terms'].'%')
                    ->orWhere('breed', 'like', '%'.$search['terms'].'%')))
                ->when($search['min'] !== null, fn ($builder) => $builder
                    ->whereRaw('COALESCE(price_min, price) IS NOT NULL')
                    ->whereRaw('COALESCE(price_max, price_min, price) IS NOT NULL')
                    ->whereRaw('COALESCE(price_min, price) <= ?', [$search['max']])
                    ->whereRaw('COALESCE(price_max, price_min, price) >= ?', [$search['min']]))
                ->latest('id')
                ->get();

        return view('public.search', [
            'query' => $query,
            'scopeLabel' => match ($search['species']) {
                'cow' => 'sapi',
                'goat' => 'kambing',
                default => 'sapi dan kambing',
            },
            'priceRange' => $search['min'] !== null
                ? ['min' => $search['min'], 'max' => $search['max']]
                : null,
            'cows' => $cows,
            'goats' => $goats,
        ]);
    }
}
