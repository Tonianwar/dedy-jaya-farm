@extends('layouts.app')

@section('title', 'Data kambing kurban')

@section('content')
    <section class="admin-heading">
        <div><p class="eyebrow eyebrow-green">INVENTARIS DIGITAL</p><h1>Data kambing kurban</h1><p class="muted">Kelola kambing tersedia, booking aktif, dan histori penjualan.</p></div>
        <div class="admin-heading-actions">
            <a class="button button-outline" href="{{ route('admin.goat-tags.index') }}">QR kambing</a>
            <a class="button button-dark" href="{{ route('admin.goats.create') }}">+ Tambah kambing</a>
        </div>
    </section>

    <section class="admin-panel">
        <nav class="cow-status-tabs" aria-label="Status kambing">
            @foreach (['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Riwayat terjual'] as $statusValue => $statusLabel)
                <a class="{{ $status === $statusValue ? 'is-active' : '' }}" href="{{ route('admin.goats.index', array_filter(['status' => $statusValue, 'q' => $search ?: null, 'per_page' => $perPage])) }}">
                    {{ $statusLabel }} <span>{{ $statusCounts[$statusValue] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>
        <form class="search-form admin-search admin-cow-search" method="GET" action="{{ route('admin.goats.index') }}">
            <input type="hidden" name="status" value="{{ $status }}">
            <label class="sr-only" for="goat-admin-search">Cari kambing</label>
            <input id="goat-admin-search" type="search" name="q" value="{{ $search }}" placeholder="Cari nama, nomor tag, atau ras">
            <label class="admin-page-size" for="goat-admin-per-page">Baris per halaman
                <select id="goat-admin-per-page" name="per_page">
                    @foreach ([15, 30, 50] as $pageSize)
                        <option value="{{ $pageSize }}" @selected($perPage === $pageSize)>{{ $pageSize }}</option>
                    @endforeach
                </select>
            </label>
            <button class="button button-dark" type="submit">Terapkan</button>
        </form>
        <p class="pagination-summary">@if ($goats->total() > 0) Menampilkan {{ $goats->firstItem() }}–{{ $goats->lastItem() }} dari {{ $goats->total() }} data kambing @else Tidak ada data kambing @endif</p>
        @if ($goats->isNotEmpty())
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Identitas</th><th>Ras / kelamin</th><th>Bobot awal</th><th>{{ $status === 'sold' ? 'Pembeli / nilai jual' : ($status === 'booked' ? 'Pemesan / DP' : 'Harga') }}</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($goats as $goat)
                            <tr>
                                <td><strong>{{ $goat->display_name }}</strong><small>Tag {{ $goat->tag_number }} · Masuk {{ $goat->arrived_at->format('d/m/Y') }}</small></td>
                                <td>{{ $goat->breed }}<small>{{ ucfirst($goat->gender) }}</small></td>
                                <td>{{ $goat->initial_weight_kg ? number_format((float) $goat->initial_weight_kg, 1, ',', '.').' kg' : '—' }}</td>
                                <td>
                                    @if ($goat->status === 'sold' && $goat->sale)
                                        {{ $goat->sale->buyer_name }}<small>Rp {{ number_format($goat->sale->sale_amount, 0, ',', '.') }}</small>
                                    @elseif ($goat->status === 'booked' && $goat->activeBooking)
                                        {{ $goat->activeBooking->buyer_name }}<small>DP Rp {{ number_format($goat->activeBooking->down_payment, 0, ',', '.') }}</small>
                                    @else
                                        {{ $goat->price_range_label }}
                                    @endif
                                </td>
                                <td><span class="status-pill status-{{ $goat->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Terjual'][$goat->status] ?? $goat->status }}</span></td>
                                <td><a class="text-link" href="{{ route('admin.goats.show', $goat) }}">Kelola ↗</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="pagination-wrap">{{ $goats->links() }}</div>
        @else
            <div class="empty-state empty-state-small"><h3>{{ $search ? 'Kambing tidak ditemukan' : 'Belum ada kambing pada status ini' }}</h3><p>{{ $search ? 'Coba kata kunci yang berbeda.' : 'Tambahkan kambing kurban untuk mulai mengelola inventaris.' }}</p></div>
        @endif
    </section>
@endsection
