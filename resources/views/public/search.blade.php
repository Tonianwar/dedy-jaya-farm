@extends('layouts.app')

@section('title', 'Hasil pencarian ternak')

@section('content')
    <section class="catalog-hero catalog-hero-compact">
        <div class="hero-copy">
            <p class="eyebrow">HASIL PENCARIAN · DEDY JAYA FARM</p>
            <h1>Temukan ternak yang tepat.</h1>
            <p class="hero-description">Pencarian untuk “{{ $query }}” mencakup {{ $scopeLabel }} yang tersedia.</p>
            @if ($priceRange)
                <p class="hero-description">Rentang harga Rp {{ number_format($priceRange['min'], 0, ',', '.') }} – Rp {{ number_format($priceRange['max'], 0, ',', '.') }}</p>
            @endif
        </div>
        <div class="hero-stamp"><span class="stamp-top">DEDY JAYA</span><span class="stamp-icon">✳</span><span class="stamp-bottom">PENCARIAN TERNAK</span></div>
        <div class="hero-number">03<span> / HASIL PENCARIAN</span></div>
    </section>

    <section class="search-results-section">
        <form class="home-smart-search search-results-search" role="search" method="GET" action="{{ route('livestock.search') }}">
            <div class="home-smart-search-copy">
                <p class="eyebrow eyebrow-green">UBAH PENCARIAN</p>
                <h2>Cari sapi dan kambing.</h2>
            </div>
            <div class="home-smart-search-form">
                <label class="sr-only" for="search-livestock-query">Cari sapi atau kambing</label>
                <input id="search-livestock-query" type="search" name="q" value="{{ $query }}" placeholder="Nama, ras, atau contoh: 2,5 sampai 3jt">
                <button class="button button-dark" type="submit">Cari ternak <span aria-hidden="true">↗</span></button>
            </div>
        </form>

        @if ($cows->isEmpty() && $goats->isEmpty())
            <div class="empty-state">
                <span class="empty-icon">✳</span>
                <h2>Belum ada ternak yang cocok</h2>
                <p>Coba rentang harga atau kata kunci lain, atau lihat semua ternak yang tersedia.</p>
                <div class="hero-actions">
                    <a class="button button-outline" href="{{ route('catalog') }}">Lihat katalog sapi</a>
                    <a class="button button-outline" href="{{ route('goats.index') }}">Lihat katalog kambing</a>
                </div>
            </div>
        @endif

        @if ($cows->isNotEmpty())
            <div class="section-heading">
                <div><p class="eyebrow eyebrow-green">SAPI TERSEDIA</p><h2>Hasil sapi</h2></div>
                <span class="result-count">{{ $cows->count() }} ekor</span>
            </div>
            <div class="cow-grid search-result-grid">
                @foreach ($cows as $cow)
                    <article class="cow-card">
                        <a class="cow-card-image" href="{{ route('cows.show', $cow->currentTag?->slug ?? $cow->slug) }}">
                            @if ($cow->photo_url)<img src="{{ $cow->photo_url }}" alt="Foto {{ $cow->display_name }}" loading="lazy">@else<span class="image-placeholder" aria-hidden="true">✳</span>@endif
                            <span class="status-pill status-available">Tersedia</span>
                            <span class="card-image-tag">{{ $cow->tag_number }}</span>
                        </a>
                        <div class="cow-card-body">
                            <div class="cow-card-meta"><span>{{ $cow->breed }}</span><span>{{ ucfirst($cow->gender) }}</span></div>
                            <h3><a href="{{ route('cows.show', $cow->currentTag?->slug ?? $cow->slug) }}">{{ $cow->display_name }}</a></h3>
                            <div class="cow-card-stats"><span>Bobot terkini <strong>{{ $cow->current_weight ? number_format((float) $cow->current_weight, 0, ',', '.') : '—' }} kg</strong></span></div>
                            <strong class="price cow-price-range">{{ $cow->price_range_label }}</strong>
                            <a class="button button-negotiate" href="https://wa.me/6289525378346?text={{ rawurlencode('Halo, saya ingin info lebih lanjut tentang '.$cow->display_name.' ('.$cow->tag_number.'). Profil sapi: '.\App\Support\CowPublicUrl::for($cow)) }}" target="_blank" rel="noopener noreferrer">NEGO VIA WHATSAPP <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($goats->isNotEmpty())
            <div class="section-heading search-result-heading">
                <div><p class="eyebrow eyebrow-green">KAMBING TERSEDIA</p><h2>Hasil kambing</h2></div>
                <span class="result-count">{{ $goats->count() }} ekor</span>
            </div>
            <div class="cow-grid search-result-grid">
                @foreach ($goats as $goat)
                    <article class="cow-card">
                        <a class="cow-card-image" href="{{ route('goats.show', $goat->slug) }}">
                            @if ($goat->photo_url)<img src="{{ $goat->photo_url }}" alt="Foto {{ $goat->display_name }}" loading="lazy">@else<span class="image-placeholder" aria-hidden="true">✳</span>@endif
                            <span class="status-pill status-available">Tersedia</span>
                            <span class="card-image-tag">{{ $goat->tag_number }}</span>
                        </a>
                        <div class="cow-card-body">
                            <div class="cow-card-meta"><span>{{ $goat->breed }}</span><span>{{ ucfirst($goat->gender) }}</span></div>
                            <h3><a href="{{ route('goats.show', $goat->slug) }}">{{ $goat->display_name }}</a></h3>
                            <div class="cow-card-stats"><span>Bobot terkini <strong>{{ $goat->current_weight ? number_format((float) $goat->current_weight, 1, ',', '.') : '—' }} kg</strong></span></div>
                            <strong class="price cow-price-range">{{ $goat->price_range_label }}</strong>
                            <a class="button button-negotiate" href="https://wa.me/6289525378346?text={{ rawurlencode('Halo, saya ingin info lebih lanjut tentang '.$goat->display_name.' ('.$goat->tag_number.'). Profil kambing: '.\App\Support\GoatPublicUrl::for($goat)) }}" target="_blank" rel="noopener noreferrer">NEGO VIA WHATSAPP <span aria-hidden="true">↗</span></a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
@endsection
