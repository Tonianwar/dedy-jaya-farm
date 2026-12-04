@extends('layouts.app')

@section('title', 'Katalog kambing kurban')

@section('content')
    <section class="catalog-hero catalog-hero-compact">
        <div class="hero-copy"><p class="eyebrow">KAMBING KURBAN · DEDY JAYA FARM</p><h1>Pilih dengan yakin.</h1><p class="hero-description">Kenali setiap kambing melalui profil individu, harga, bobot, dan riwayat perawatannya.</p><a class="button button-light" href="#daftar-kambing">Jelajahi kambing <span aria-hidden="true">↓</span></a></div>
        <div class="hero-stamp"><span class="stamp-top">DEDY JAYA</span><span class="stamp-icon">✳</span><span class="stamp-bottom">KAMBING KURBAN</span></div>
        <div class="hero-number">02<span> / KAMBING KURBAN</span></div>
    </section>
    <section class="catalog-section" id="daftar-kambing">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">KATALOG TERSEDIA</p><h2>Kambing kurban pilihan</h2>@if ($smartPriceRange)<p class="section-description">Rentang harga Rp {{ number_format($smartPriceRange['min'], 0, ',', '.') }} – Rp {{ number_format($smartPriceRange['max'], 0, ',', '.') }}</p>@endif</div><span class="result-count">{{ $goats->total() }} ekor tersedia</span></div>
        <form class="catalog-filter-form" method="GET" action="{{ route('goats.index') }}" data-responsive-page-size>
            <input type="hidden" name="per_page" value="{{ $perPage }}">
            <div class="catalog-filters-grid">
                <label for="goat-search">Cari kambing<input id="goat-search" type="search" name="q" value="{{ $search }}" placeholder="Nama, ras, atau contoh: 2,5 sampai 3jt"></label>
                <label for="goat-breed">Ras kambing<select id="goat-breed" name="breed"><option value="">Semua jenis</option>@foreach ($breeds as $availableBreed)<option value="{{ $availableBreed }}" @selected($breed === $availableBreed)>{{ $availableBreed }}</option>@endforeach</select></label>
                <fieldset class="weight-range"><legend>Berat badan (kg)</legend><div><label class="sr-only" for="goat-weight-min">Berat minimum</label><input id="goat-weight-min" type="number" name="weight_min" min="0" max="99999" step="0.1" value="{{ $weightMin }}" placeholder="Minimum"><label class="sr-only" for="goat-weight-max">Berat maksimum</label><input id="goat-weight-max" type="number" name="weight_max" min="0" max="99999" step="0.1" value="{{ $weightMax }}" placeholder="Maksimum"></div></fieldset>
                <label for="goat-price-sort">Urutkan harga<select id="goat-price-sort" name="price_sort"><option value="newest" @selected($priceSort === 'newest')>Terbaru</option><option value="price_asc" @selected($priceSort === 'price_asc')>Termurah</option><option value="price_desc" @selected($priceSort === 'price_desc')>Termahal</option></select></label>
            </div>
            <div class="catalog-filter-actions"><button class="button button-dark" type="submit">Terapkan filter</button>@if ($hasFilters)<a class="text-link" href="{{ route('goats.index') }}">Hapus filter</a>@endif</div>
        </form>
        @if ($goats->isNotEmpty())
            <div class="cow-grid">
                @foreach ($goats as $goat)
                    <article class="cow-card">
                        <a class="cow-card-image" href="{{ route('goats.show', $goat->slug) }}">@if ($goat->photo_url)<img src="{{ $goat->photo_url }}" alt="Foto {{ $goat->display_name }}" loading="lazy">@else<span class="image-placeholder" aria-hidden="true">✳</span>@endif<span class="status-pill status-available">Tersedia</span><span class="card-image-tag">{{ $goat->tag_number }}</span></a>
                        <div class="cow-card-body">
                            <div class="cow-card-meta"><span>{{ $goat->breed }}</span><span>{{ ucfirst($goat->gender) }}</span></div>
                            <h3><a href="{{ route('goats.show', $goat->slug) }}">{{ $goat->display_name }}</a></h3>
                            <div class="cow-card-stats"><span>Bobot terkini <strong>{{ $goat->current_weight ? number_format((float) $goat->current_weight, 1, ',', '.') : '—' }} kg</strong></span><span>Umur <strong>{{ $goat->age_label ?? '—' }}</strong></span></div>
                            <strong class="price cow-price-range">{{ $goat->price_range_label }}</strong>
                            <a class="button button-negotiate" href="https://wa.me/6289525378346?text={{ rawurlencode('Halo, saya ingin info lebih lanjut tentang '.$goat->display_name.' ('.$goat->tag_number.'). Profil kambing: '.\App\Support\GoatPublicUrl::for($goat)) }}" target="_blank" rel="noopener noreferrer">NEGO VIA WHATSAPP <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
            <div class="pagination-wrap">{{ $goats->links() }}</div>
            <p class="pagination-summary">Menampilkan {{ $goats->firstItem() }}–{{ $goats->lastItem() }} dari {{ $goats->total() }} kambing tersedia</p>
        @else
            <div class="empty-state"><span class="empty-icon">✳</span><h3>{{ $hasFilters ? 'Kambing tidak ditemukan' : 'Belum ada kambing di katalog' }}</h3><p>{{ $hasFilters ? 'Coba ubah filter yang dipilih.' : 'Silakan kembali lagi nanti untuk melihat kambing yang tersedia.' }}</p>@if ($hasFilters)<a class="button button-outline" href="{{ route('goats.index') }}">Lihat semua kambing</a>@endif</div>
        @endif
    </section>
@endsection
