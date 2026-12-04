<?php

namespace App\Http\Controllers;

use App\Models\Goat;
use App\Support\GoatPublicUrl;
use App\Support\LivestockSearchQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicGoatController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'breed' => ['nullable', 'string', 'max:100'],
            'weight_min' => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'weight_max' => ['nullable', 'numeric', 'min:0', 'max:99999', 'gte:weight_min'],
            'price_sort' => ['nullable', 'in:newest,price_asc,price_desc'],
            'per_page' => ['nullable', 'integer', 'in:6,9'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));
        $smartSearch = LivestockSearchQuery::parse($search);
        $textSearch = $smartSearch['terms'];
        $breed = $filters['breed'] ?? '';
        $weightMin = isset($filters['weight_min']) ? (float) $filters['weight_min'] : null;
        $weightMax = isset($filters['weight_max']) ? (float) $filters['weight_max'] : null;
        $priceSort = $filters['price_sort'] ?? 'newest';
        $perPage = (int) ($filters['per_page'] ?? 9);
        $goats = Goat::query()
            ->where('status', 'available')
            ->with(['latestWeightLog', 'currentTag', 'photos'])
            ->when($textSearch !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('tag_number', 'like', '%'.$textSearch.'%')
                ->orWhere('name', 'like', '%'.$textSearch.'%')
                ->orWhere('breed', 'like', '%'.$textSearch.'%')))
            ->when($breed, fn ($query) => $query->where('breed', $breed))
            ->when($smartSearch['min'] !== null, fn ($query) => $query
                ->whereRaw('COALESCE(price_min, price) IS NOT NULL')
                ->whereRaw('COALESCE(price_max, price_min, price) IS NOT NULL')
                ->whereRaw('COALESCE(price_min, price) <= ?', [$smartSearch['max']])
                ->whereRaw('COALESCE(price_max, price_min, price) >= ?', [$smartSearch['min']]))
            ->when($weightMin !== null, fn ($query) => $query->whereRaw(
                'CAST(COALESCE((SELECT weight_kg FROM goat_weight_logs WHERE goat_weight_logs.goat_id = goats.id ORDER BY weighed_at DESC, id DESC LIMIT 1), goats.initial_weight_kg) AS DECIMAL(10, 2)) >= CAST(? AS DECIMAL(10, 2))',
                [$weightMin],
            ))
            ->when($weightMax !== null, fn ($query) => $query->whereRaw(
                'CAST(COALESCE((SELECT weight_kg FROM goat_weight_logs WHERE goat_weight_logs.goat_id = goats.id ORDER BY weighed_at DESC, id DESC LIMIT 1), goats.initial_weight_kg) AS DECIMAL(10, 2)) <= CAST(? AS DECIMAL(10, 2))',
                [$weightMax],
            ))
            ->when($priceSort === 'price_asc', fn ($query) => $query->orderByRaw('CASE WHEN COALESCE(price_min, price) IS NULL THEN 1 ELSE 0 END')->orderByRaw('COALESCE(price_min, price)'))
            ->when($priceSort === 'price_desc', fn ($query) => $query->orderByRaw('CASE WHEN COALESCE(price_min, price) IS NULL THEN 1 ELSE 0 END')->orderByRaw('COALESCE(price_min, price) DESC'))
            ->when($priceSort === 'newest', fn ($query) => $query->latest('created_at'))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('public.goats.index', [
            'goats' => $goats,
            'search' => $search,
            'smartPriceRange' => $smartSearch['min'] !== null
                ? ['min' => $smartSearch['min'], 'max' => $smartSearch['max']]
                : null,
            'breed' => $breed,
            'breeds' => Goat::query()->where('status', 'available')->select('breed')->distinct()->orderBy('breed')->pluck('breed'),
            'weightMin' => $weightMin,
            'weightMax' => $weightMax,
            'priceSort' => $priceSort,
            'perPage' => $perPage,
            'hasFilters' => $search !== '' || $breed !== '' || $weightMin !== null || $weightMax !== null || $priceSort !== 'newest',
        ]);
    }

    public function show(string $slug): View
    {
        $goat = Goat::query()->where('slug', $slug)->firstOrFail();
        $goat->load([
            'latestWeightLog',
            'weightLogs' => fn ($query) => $query->latest('weighed_at'),
            'healthRecords' => fn ($query) => $query->latest('recorded_at'),
            'photos',
        ]);
        $chartLogs = $goat->weightLogs->sortBy([['weighed_at', 'asc'], ['id', 'asc']])->values();
        $chartWeights = $chartLogs->map(fn ($log) => (float) $log->weight_kg);
        $chartMin = $chartWeights->min();
        $chartMax = $chartWeights->max();
        $chartRange = max(($chartMax ?? 0) - ($chartMin ?? 0), 10);
        $chartPoints = $chartLogs->map(fn ($log, $index) => [
            'x' => $chartLogs->count() > 1 ? 40 + $index * (680 / ($chartLogs->count() - 1)) : 380,
            'y' => 155 - ((((float) $log->weight_kg) - (($chartMin ?? 0) - $chartRange * .15)) / ($chartRange * 1.3)) * 120,
            'weight' => (float) $log->weight_kg,
            'date' => $log->weighed_at->format('d/m/Y'),
        ]);
        $chartLine = $chartPoints->map(fn ($point) => $point['x'].','.$point['y'])->implode(' ');
        $chartChange = $chartPoints->count() > 1
            ? $chartPoints->last()['weight'] - $chartPoints->first()['weight']
            : null;
        $message = rawurlencode(
            'Halo, saya ingin info lebih lanjut tentang '.$goat->display_name.' ('.$goat->tag_number.'). '
            .'Profil kambing: '.GoatPublicUrl::for($goat),
        );

        return view('public.goats.show', [
            'goat' => $goat,
            'whatsappUrl' => 'https://wa.me/6289525378346?text='.$message,
            'chartLogs' => $chartLogs,
            'chartPoints' => $chartPoints,
            'chartLine' => $chartLine,
            'chartChange' => $chartChange,
        ]);
    }
}
