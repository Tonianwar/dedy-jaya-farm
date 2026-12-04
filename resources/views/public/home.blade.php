@extends('layouts.app')

@section('title', 'Peternakan Sapi Banyumas')

@section('content')
    @if ($showHomeHero)
        <section class="home-hero">
            <div class="hero-landscape" data-parallax style="background-image: url('{{ asset('images/cattle/pasture-01.svg') }}')"></div>
            <div class="hero-grain" aria-hidden="true"></div>
            <div class="hero-glass" data-reveal>
                <p class="eyebrow">{{ $heroEyebrow }}</p>
                <h1>{{ $heroTitle }}</h1>
                <p class="hero-description">{{ $heroDescription }}</p>
                <div class="hero-actions">
                    <a class="button button-light" href="{{ route('catalog') }}">Jelajahi sapi <span aria-hidden="true">↗</span></a>
                    <a class="hero-secondary-link" href="{{ route('goats.index') }}">Kambing kurban <span aria-hidden="true">↗</span></a>
                </div>
            </div>
            <div class="hero-caption"><span>01 — 03</span><span>TERNAK TERPILIH · BANYUMAS</span></div>
            <div class="hero-orbit" aria-hidden="true"><span>FARM · FAMILY · FUTURE</span><i>✳</i><span>TRACEABILITY SINCE 2026</span></div>
        </section>
    @endif

    <section class="home-smart-search" aria-labelledby="home-smart-search-title">
        <div class="home-smart-search-copy">
            <p class="eyebrow eyebrow-green">PENCARIAN TERNAK</p>
            <h2 id="home-smart-search-title">Temukan sapi atau kambing sesuai anggaran.</h2>
            <p>Cari nama, ras, atau harga. Contoh: “sapi 25 sampai 30jt” atau “kambing 2,5 sampai 3jt”.</p>
        </div>
        <form class="home-smart-search-form" role="search" method="GET" action="{{ route('livestock.search') }}">
            <label class="sr-only" for="home-livestock-search">Cari sapi atau kambing berdasarkan harga, nama, atau ras</label>
            <input id="home-livestock-search" type="search" name="q" placeholder="Contoh: sapi 25 sampai 30jt" autocomplete="off">
            <button class="button button-dark" type="submit">Cari ternak <span aria-hidden="true">↗</span></button>
        </form>
    </section>

    @if ($showHomeTraceability)
        <section class="traceability-strip" data-reveal aria-label="Ringkasan ternak tersedia">
            <div class="traceability-count"><strong>{{ number_format($availableCount) }}</strong><span>EKOR TERSEDIA</span></div>
            <div class="traceability-divider" aria-hidden="true"></div>
            <div class="traceability-copy"><span>SETIAP TERNAK PUNYA CERITA</span><p>Satu identitas. Catatan yang jelas. Dirawat dengan perhatian. <strong>{{ number_format($availableGoatCount) }} kambing kurban tersedia.</strong></p></div>
            <a href="{{ route('catalog') }}">Lihat katalog <span aria-hidden="true">↗</span></a>
        </section>
    @endif

    @if ($showHomeFeatured)
        <section class="featured-section" id="pilihan">
        <div class="section-heading" data-reveal>
            <div><p class="eyebrow eyebrow-green">KATALOG PILIHAN</p><h2>Kenali sebelum memilih.</h2><p class="section-description">Lihat profil, bobot, dan perjalanan setiap individu ternak.</p></div>
            <a class="button button-outline" href="{{ route('catalog') }}">Semua sapi <span aria-hidden="true">↗</span></a>
        </div>
        @if ($featuredCows->isNotEmpty())
            <div class="featured-cow-rail" role="region" aria-label="Katalog pilihan sapi">
              <div class="featured-cow-track">
                @foreach ($featuredCows as $cow)
                    <article class="cow-card" data-reveal>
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
            </div>
        @else
            <div class="empty-state"><h3>Belum ada sapi pilihan</h3><p>Pilih sapi yang ingin ditampilkan di beranda melalui Pengaturan admin.</p></div>
        @endif
        <div class="section-heading goat-featured-heading" data-reveal>
            <div><p class="eyebrow eyebrow-green">KAMBING KURBAN</p><h2>Pilihan kambing kurban.</h2><p class="section-description">Profil, bobot, dan catatan perawatan setiap kambing tersedia secara transparan.</p></div>
            <a class="button button-outline" href="{{ route('goats.index') }}">Semua kambing <span aria-hidden="true">↗</span></a>
        </div>
        @if ($featuredGoats->isNotEmpty())
            <div class="featured-cow-rail" role="region" aria-label="Katalog pilihan kambing">
                <div class="featured-cow-track">
                    @foreach ($featuredGoats as $goat)
                        <article class="cow-card" data-reveal>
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
            </div>
        @else
            <div class="empty-state"><h3>Belum ada kambing pilihan</h3><p>Pilih kambing yang ingin ditampilkan melalui Pengaturan admin.</p><a class="button button-outline" href="{{ route('goats.index') }}">Lihat katalog kambing</a></div>
        @endif
        </section>
    @endif

    @if ($showHomeCareStory)
        <section class="care-story" data-reveal>
            <div class="care-photo">
                <img src="{{ asset('images/cattle/pasture-03.svg') }}" alt="Ilustrasi suasana peternakan sapi di Banyumas" loading="lazy">
                <span class="care-photo-note">CATATAN PEMELIHARAAN · DEDY JAYA FARM</span>
            </div>
            <div class="care-story-copy">
                <p class="eyebrow eyebrow-green">DIRAWAT DENGAN KONSISTEN</p>
                <h2>Perjalanan setiap sapi, tercatat.</h2>
                <p>Identitas digital membantu kami menghubungkan setiap ternak dengan catatan pertumbuhan, penimbangan, dan perawatan kesehatannya.</p>
                <div class="care-points">
                    <div><span>01</span><strong>Riwayat bobot</strong><small>Perubahan berat badan dari waktu ke waktu.</small></div>
                    <div><span>02</span><strong>Catatan kesehatan</strong><small>Vaksinasi, perawatan, dan pengobatan.</small></div>
                    <div><span>03</span><strong>Informasi transparan</strong><small>Profil ternak terbuka lewat pemindaian QR.</small></div>
                </div>
            </div>
        </section>
    @endif

    @if ($showHomeContact)
        <section class="contact-panel" id="kontak" data-reveal>
            <div class="contact-heading">
                <p class="eyebrow">MARI BERKUNJUNG</p>
                <h2>Terbuka untuk<br><em>berbincang.</em></h2>
                <p>Kunjungi peternakan atau hubungi kami untuk informasi sapi yang tersedia.</p>
                @if ($whatsapp)
                    <a class="button button-light" href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener noreferrer">Hubungi via WhatsApp <span aria-hidden="true">↗</span></a>
                @endif
            </div>
            <div class="contact-details">
                <div><span>ALAMAT</span><p>{{ $address }}</p><a class="contact-map-link" href="{{ $googleMapsUrl }}" target="_blank" rel="noopener noreferrer">Buka di Google Maps <span aria-hidden="true">↗</span></a></div>
                @if ($contactPhone)<div><span>TELEPON</span><p><a href="tel:{{ $contactPhone }}">{{ $contactPhone }}</a></p></div>@endif
                @if ($contactEmail)<div><span>EMAIL</span><p><a href="mailto:{{ $contactEmail }}">{{ $contactEmail }}</a></p></div>@endif
                @if ($openingHours)<div><span>JAM KUNJUNGAN</span><p>{{ $openingHours }}</p></div>@endif
                @if ($instagramUrl)<div><span>INSTAGRAM</span><p><a href="{{ $instagramUrl }}" target="_blank" rel="noopener noreferrer">@dedyjayafarm ↗</a></p></div>@endif
            </div>
            <div class="contact-ornament" aria-hidden="true">✳</div>
        </section>
    @endif
@endsection
