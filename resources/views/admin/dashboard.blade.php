@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <section class="admin-heading">
        <div><p class="eyebrow eyebrow-green">PANEL PETERNAKAN</p><h1>Dashboard</h1><p class="muted">Ringkasan pengelolaan ternak Dedy Jaya Farm.</p></div>
        <div class="admin-heading-actions">
            <a class="button button-outline" href="{{ route('admin.goat-tags.index') }}">QR kambing</a>
            <a class="button button-dark" href="{{ route('admin.cows.create') }}">+ Tambah sapi baru</a>
            <a class="button button-dark" href="{{ route('admin.goats.create') }}">+ Tambah kambing</a>
        </div>
    </section>

    <div class="stats-grid">
        <article class="stat-card stat-card-dark"><span>Total ternak tercatat</span><strong>{{ number_format($totalCows + $totalGoats) }}</strong><small>{{ $totalCows }} sapi · {{ $totalGoats }} kambing</small></article>
        <article class="stat-card"><span>Tersedia di katalog</span><strong>{{ number_format($availableCows + $availableGoats) }}</strong><small>{{ $availableCows }} sapi · {{ $availableGoats }} kambing</small></article>
        <article class="stat-card"><span>Sedang terbooking</span><strong>{{ number_format($bookedCows + $bookedGoats) }}</strong><small>{{ $bookedCows }} sapi · {{ $bookedGoats }} kambing</small></article>
        <article class="stat-card"><span>Sudah terjual</span><strong>{{ number_format($soldCows + $soldGoats) }}</strong><small>{{ $soldCows }} sapi · {{ $soldGoats }} kambing</small></article>
        <article class="stat-card"><span>Total omzet tercatat</span><strong class="stat-revenue">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</strong><small>DP booking aktif Rp {{ number_format($activeBookingDeposits, 0, ',', '.') }}</small></article>
    </div>

    @php
        $chartWidth = 760;
        $chartHeight = 270;
        $chartTop = 24;
        $chartBottom = 195;
        $chartMaxRevenue = max(10000000, ceil($monthlySales->max('revenue') / 10000000) * 10000000);
        $chartTicks = collect(range(0, 3))->map(fn ($index) => [
            'y' => $chartBottom - $index * (($chartBottom - $chartTop) / 3),
            'value' => $chartMaxRevenue * $index / 3,
        ]);
    @endphp
    <section class="dashboard-charts" aria-label="Analisis bisnis peternakan">
        <article class="admin-panel dashboard-chart-panel">
            <div class="section-heading">
                <div><p class="eyebrow eyebrow-green">PERFORMA PENJUALAN</p><h2>Omzet 6 bulan terakhir</h2><p class="dashboard-chart-subtitle">Omzet sapi dan kambing; angka di bawah grafik menunjukkan jumlah ternak terjual.</p></div>
                <span class="dashboard-chart-highlight">Bulan ini<strong>Rp {{ number_format($salesThisMonth['revenue'], 0, ',', '.') }}</strong></span>
            </div>
            <div class="dashboard-chart-scroll">
                <svg class="dashboard-sales-chart" viewBox="0 0 {{ $chartWidth }} {{ $chartHeight }}" role="img" aria-labelledby="sales-chart-title sales-chart-description">
                    <title id="sales-chart-title">Grafik omzet penjualan enam bulan terakhir</title>
                    <desc id="sales-chart-description">Grafik batang menunjukkan omzet bulanan dan jumlah sapi terjual.</desc>
                    @foreach ($chartTicks as $tick)
                        <line class="dashboard-chart-gridline" x1="62" y1="{{ $tick['y'] }}" x2="748" y2="{{ $tick['y'] }}"></line>
                        <text class="dashboard-chart-axis-label" x="54" y="{{ $tick['y'] + 4 }}" text-anchor="end">{{ number_format($tick['value'] / 1000000, 0, ',', '.') }} jt</text>
                    @endforeach
                    @foreach ($monthlySales as $index => $month)
                        @php
                            $barHeight = $month['revenue'] > 0 ? ($month['revenue'] / $chartMaxRevenue) * ($chartBottom - $chartTop) : 0;
                            $barX = 82 + $index * 112;
                        @endphp
                        <rect class="dashboard-sales-bar {{ $month['revenue'] > 0 ? '' : 'dashboard-sales-bar-empty' }}" x="{{ $barX }}" y="{{ $chartBottom - $barHeight }}" width="48" height="{{ max($barHeight, 2) }}" rx="5">
                            <title>{{ $month['month'] }}: Rp {{ number_format($month['revenue'], 0, ',', '.') }} · {{ $month['count'] }} ternak terjual</title>
                        </rect>
                        <text class="dashboard-chart-month" x="{{ $barX + 24 }}" y="220" text-anchor="middle">{{ $month['label'] }}</text>
                        <text class="dashboard-chart-count" x="{{ $barX + 24 }}" y="242" text-anchor="middle">{{ $month['count'] }} ekor</text>
                    @endforeach
                </svg>
            </div>
            @if ($monthlySales->sum('count') === 0)
                <p class="dashboard-chart-empty">Belum ada transaksi penjualan dalam enam bulan terakhir.</p>
            @endif
        </article>

        <article class="admin-panel dashboard-chart-panel dashboard-stock-panel">
            <div class="section-heading">
                <div><p class="eyebrow eyebrow-green">KONDISI TERNAK</p><h2>Status inventaris</h2><p class="dashboard-chart-subtitle">Gabungan inventaris sapi dan kambing saat ini.</p></div>
            </div>
            <div class="dashboard-stock-content">
                <div class="dashboard-stock-donut">
                    <svg viewBox="0 0 120 120" role="img" aria-labelledby="stock-chart-title stock-chart-description">
                        <title id="stock-chart-title">Komposisi status sapi</title>
                        <desc id="stock-chart-description">{{ $availableCows + $availableGoats }} tersedia, {{ $bookedCows + $bookedGoats }} terbooking, {{ $soldCows + $soldGoats }} terjual, dari {{ $statusTotal }} individu.</desc>
                        <circle class="dashboard-stock-track" cx="60" cy="60" r="48"></circle>
                        @foreach ($statusSegments->where('count', '>', 0) as $segment)
                            <circle
                                class="dashboard-stock-segment"
                                cx="60"
                                cy="60"
                                r="48"
                                stroke="{{ $segment['color'] }}"
                                stroke-dasharray="{{ $segment['length'] }} {{ $statusCircumference - $segment['length'] }}"
                                stroke-dashoffset="{{ -$segment['offset'] }}">
                            </circle>
                        @endforeach
                        <text class="dashboard-stock-total" x="60" y="58" text-anchor="middle">{{ number_format($statusTotal) }}</text>
                        <text class="dashboard-stock-total-label" x="60" y="74" text-anchor="middle">INDIVIDU</text>
                    </svg>
                </div>
                <div class="dashboard-stock-legend">
                    @foreach ($statusSegments as $segment)
                        <div class="dashboard-stock-legend-item">
                            <span class="dashboard-stock-dot" style="--status-color: {{ $segment['color'] }}"></span>
                            <span>{{ $segment['label'] }}</span>
                            <strong>{{ number_format($segment['count']) }}</strong>
                            <small>{{ $statusTotal > 0 ? number_format($segment['count'] / $statusTotal * 100, 0) : 0 }}%</small>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="dashboard-booking-note"><span>DP aktif</span><strong>Rp {{ number_format($activeBookingDeposits, 0, ',', '.') }}</strong></div>
        </article>
    </section>

    <section class="admin-panel">
        <div class="section-heading">
            <div><p class="eyebrow eyebrow-green">DATA TERBARU · SAPI</p><h2>Sapi terakhir ditambahkan</h2></div>
            <a class="text-link" href="{{ route('admin.cows.index') }}">Semua data sapi →</a>
        </div>
        @if ($recentCows->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Identitas</th><th>Ras</th><th>Harga</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($recentCows as $cow)
                            <tr>
                                <td><strong>{{ $cow->display_name }}</strong><small>Tag {{ $cow->tag_number }}</small></td>
                                <td>{{ $cow->breed }}</td>
                                <td>{{ $cow->price_range_label }}</td>
                                <td><span class="status-pill status-{{ $cow->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Terjual'][$cow->status] ?? $cow->status }}</span></td>
                                <td><a class="text-link" href="{{ route('admin.cows.show', $cow) }}">Kelola ↗</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state empty-state-small"><h3>Belum ada data sapi</h3><p>Tambahkan individu pertama untuk mulai mencatat riwayatnya.</p><a class="button button-outline" href="{{ route('admin.cows.create') }}">Tambah sapi</a></div>
        @endif
    </section>

    <section class="admin-panel dashboard-recent-goats">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">DATA TERBARU · KAMBING</p><h2>Kambing terakhir ditambahkan</h2></div><a class="text-link" href="{{ route('admin.goats.index') }}">Semua kambing →</a></div>
        @if ($recentGoats->isNotEmpty())
            <div class="table-wrap"><table><thead><tr><th>Identitas</th><th>Ras</th><th>Harga</th><th>Status</th><th></th></tr></thead><tbody>
                @foreach ($recentGoats as $goat)
                    <tr><td><strong>{{ $goat->display_name }}</strong><small>Tag {{ $goat->tag_number }}</small></td><td>{{ $goat->breed }}</td><td>{{ $goat->price_range_label }}</td><td><span class="status-pill status-{{ $goat->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Terjual'][$goat->status] ?? $goat->status }}</span></td><td><a class="text-link" href="{{ route('admin.goats.show', $goat) }}">Kelola ↗</a></td></tr>
                @endforeach
            </tbody></table></div>
        @else
            <div class="empty-state empty-state-small"><h3>Belum ada data kambing</h3><p>Tambahkan kambing pertama untuk mulai mencatat riwayatnya.</p><a class="button button-outline" href="{{ route('admin.goats.create') }}">Tambah kambing</a></div>
        @endif
    </section>

    <div class="admin-tip"><span>TIP</span><p>Domain situs dan nomor WhatsApp dapat diatur kapan saja di <a href="{{ route('admin.settings.edit') }}">Pengaturan peternakan</a>.</p></div>
    <div class="admin-tip"><span>QR</span><p>Unduh QR dari daftar <a href="{{ route('admin.cows.index') }}">Data sapi</a>, atau buka Kelola QR fisik di halaman tersebut untuk membuat tag baru.</p></div>
@endsection
