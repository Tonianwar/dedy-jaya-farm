<?php

namespace App\Http\Controllers;

use App\Models\Cow;
use App\Models\CowBooking;
use App\Models\CowSale;
use App\Models\Goat;
use App\Models\GoatBooking;
use App\Models\GoatHealthRecord;
use App\Models\GoatSale;
use App\Models\GoatWeightLog;
use App\Models\HealthRecord;
use App\Models\WeightLog;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function __invoke(): View
    {
        $monthStart = CarbonImmutable::now()->startOfMonth()->subMonths(5);
        $nextMonthStart = $monthStart->addMonths(6);
        $cowSales = CowSale::query()
            ->where('sold_at', '>=', $monthStart)
            ->where('sold_at', '<', $nextMonthStart)
            ->get(['sale_amount', 'sold_at'])
            ->all();
        $goatSales = GoatSale::query()
            ->where('sold_at', '>=', $monthStart)
            ->where('sold_at', '<', $nextMonthStart)
            ->get(['sale_amount', 'sold_at'])
            ->all();
        $salesByMonth = collect([...$cowSales, ...$goatSales])
            ->groupBy(fn (CowSale|GoatSale $sale) => $sale->sold_at->format('Y-m'));
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $monthlySales = collect(range(0, 5))
            ->map(function (int $offset) use ($monthStart, $salesByMonth, $monthNames): array {
                $month = $monthStart->addMonths($offset);
                $sales = $salesByMonth->get($month->format('Y-m'), collect());

                return [
                    'label' => $monthNames[(int) $month->format('n') - 1],
                    'month' => $month->format('F Y'),
                    'revenue' => (int) $sales->sum('sale_amount'),
                    'count' => $sales->count(),
                ];
            });
        $availableCows = Cow::where('status', 'available')->count();
        $bookedCows = Cow::where('status', 'booked')->count();
        $soldCows = Cow::where('status', 'sold')->count();
        $availableGoats = Goat::where('status', 'available')->count();
        $bookedGoats = Goat::where('status', 'booked')->count();
        $soldGoats = Goat::where('status', 'sold')->count();
        $salesThisMonth = $monthlySales->last();
        $totalRevenue = (int) CowSale::query()->sum('sale_amount') + (int) GoatSale::query()->sum('sale_amount');
        $activeBookingDeposits = (int) CowBooking::query()
            ->whereNull('cancelled_at')
            ->whereNull('converted_to_sale_at')
            ->whereHas('cow', fn ($query) => $query->where('status', 'booked'))
            ->sum('down_payment')
            + (int) GoatBooking::query()
                ->whereNull('cancelled_at')
                ->whereNull('converted_to_sale_at')
                ->whereHas('goat', fn ($query) => $query->where('status', 'booked'))
                ->sum('down_payment');
        $availableCount = $availableCows + $availableGoats;
        $bookedCount = $bookedCows + $bookedGoats;
        $soldCount = $soldCows + $soldGoats;
        $statusTotal = $availableCount + $bookedCount + $soldCount;
        $statusCircumference = 2 * pi() * 48;
        $statusOffset = 0;
        $statusSegments = collect([
            ['label' => 'Tersedia', 'count' => $availableCount, 'color' => '#477a4f'],
            ['label' => 'Terbooking', 'count' => $bookedCount, 'color' => '#d39b37'],
            ['label' => 'Terjual', 'count' => $soldCount, 'color' => '#8c6550'],
        ])->map(function (array $segment) use ($statusTotal, $statusCircumference, &$statusOffset): array {
            $length = $statusTotal > 0 ? $statusCircumference * $segment['count'] / $statusTotal : 0;
            $segment['length'] = $length;
            $segment['offset'] = $statusOffset;
            $statusOffset += $length;

            return $segment;
        });

        return view('admin.dashboard', [
            'totalCows' => Cow::count(),
            'totalGoats' => Goat::count(),
            'availableCows' => $availableCows,
            'bookedCows' => $bookedCows,
            'soldCows' => $soldCows,
            'availableGoats' => $availableGoats,
            'bookedGoats' => $bookedGoats,
            'soldGoats' => $soldGoats,
            'weightEntries' => WeightLog::count() + GoatWeightLog::count(),
            'healthEntries' => HealthRecord::count() + GoatHealthRecord::count(),
            'recentCows' => Cow::latest()->limit(6)->get(),
            'recentGoats' => Goat::latest()->limit(6)->get(),
            'totalRevenue' => $totalRevenue,
            'activeBookingDeposits' => $activeBookingDeposits,
            'monthlySales' => $monthlySales,
            'salesThisMonth' => $salesThisMonth,
            'statusTotal' => $statusTotal,
            'statusCircumference' => $statusCircumference,
            'statusSegments' => $statusSegments,
        ]);
    }
}
