@extends('layouts.app')

@section('title', 'Data sapi')

@section('content')
    <section class="admin-heading">
        <div><p class="eyebrow eyebrow-green">INVENTARIS DIGITAL</p><h1>Data sapi</h1><p class="muted">Kelola stok tersedia, booking aktif, dan histori penjualan.</p></div>
        <div class="admin-heading-actions">
            <a class="button button-outline" href="{{ route('admin.tags.index') }}">Kelola QR fisik</a>
            <a class="button button-dark" href="{{ route('admin.cows.create') }}">+ Tambah sapi baru</a>
        </div>
    </section>

    <section class="admin-panel">
        <nav class="cow-status-tabs" aria-label="Status sapi">
            @foreach (['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Riwayat terjual'] as $statusValue => $statusLabel)
                <a class="{{ $status === $statusValue ? 'is-active' : '' }}" href="{{ route('admin.cows.index', array_filter(['status' => $statusValue, 'q' => $search ?: null, 'per_page' => $perPage])) }}">
                    {{ $statusLabel }} <span>{{ $statusCounts[$statusValue] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>
        <form class="search-form admin-search admin-cow-search" method="GET" action="{{ route('admin.cows.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="sr-only" for="admin-search">Cari sapi</label>
            <input id="admin-search" type="search" name="q" value="{{ $search }}" placeholder="Cari nama, nomor tag, atau ras">
            <label class="admin-page-size" for="admin-per-page">Baris per halaman
                <select id="admin-per-page" name="per_page">
                    @foreach ([15, 30, 50] as $pageSize)
                        <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-dark" type="submit">Terapkan</button>
            @if ($search || $perPage !== 15)<a class="text-link" href="{{ route('admin.cows.index') }}">Reset</a>@endif
        </form>

        <p class="pagination-summary">
            @if ($cows->total() > 0)
                Menampilkan {{ $cows->firstItem() }}–{{ $cows->lastItem() }} dari {{ $cows->total() }} data sapi
            @else
                Tidak ada data sapi
            @endif
        </p>

        @if ($cows->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Identitas</th><th>Ras / kelamin</th><th>Bobot awal</th><th>{{ $status === 'sold' ? 'Pembeli / nilai jual' : ($status === 'booked' ? 'Pemesan / DP' : 'Harga') }}</th><th>Status</th><th>QR</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($cows as $cow)
                            <tr>
                                <td><strong>{{ $cow->display_name }}</strong><small>Tag {{ $cow->tag_number }} · Masuk {{ $cow->arrived_at->format('d/m/Y') }}</small></td>
                                <td>{{ $cow->breed }}<small>{{ ucfirst($cow->gender) }}</small></td>
                                <td>{{ $cow->initial_weight_kg ? number_format((float) $cow->initial_weight_kg, 1, ',', '.').' kg' : '—' }}</td>
                                <td>
                                    @if ($cow->status === 'sold' && $cow->sale)
                                        {{ $cow->sale->buyer_name }}<small>Rp {{ number_format($cow->sale->sale_amount, 0, ',', '.') }}</small>
                                    @elseif ($cow->status === 'booked' && $cow->activeBooking)
                                        {{ $cow->activeBooking->buyer_name }}<small>DP Rp {{ number_format($cow->activeBooking->down_payment, 0, ',', '.') }}</small>
                                    @else
                                        {{ $cow->price_range_label }}
                                    @endif
                                </td>
                                <td><span class="status-pill status-{{ $cow->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Terjual'][$cow->status] ?? $cow->status }}</span></td>
                                <td>
                                    @if ($cow->currentTag)
                                        <div class="tag-download-actions">
                                            <a href="{{ route('admin.tags.qr.svg', $cow->currentTag->code) }}" aria-label="Unduh QR SVG {{ $cow->display_name }}">SVG</a>
                                            <a href="{{ route('admin.tags.qr.png', $cow->currentTag->code) }}" aria-label="Unduh QR PNG {{ $cow->display_name }}">PNG</a>
                                        </div>
                                    @elseif ($cow->status === 'sold')
                                        <span class="muted">QR dilepas</span>
                                    @elseif ($cow->status === 'available')
                                        <a class="text-link" href="{{ route('admin.cows.show', $cow) }}">Pasangkan QR</a>
                                    @else
                                        <span class="muted">Belum dipasang</span>
                                    @endif
                                </td>
                                <td><a class="text-link" href="{{ route('admin.cows.show', $cow) }}">Kelola ↗</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $cows->links() }}</div>
        @else
            <div class="empty-state empty-state-small"><h3>{{ $search ? 'Sapi tidak ditemukan' : 'Belum ada sapi pada status ini' }}</h3><p>{{ $search ? 'Coba kata kunci yang berbeda.' : 'Data pada kategori ini akan muncul di sini.' }}</p></div>
        @endif
    </section>
@endsection
