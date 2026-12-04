@extends('layouts.app')

@section('title', $goat->display_name.' · Kambing kurban')

@section('content')
    <div class="breadcrumbs"><a href="{{ route('goats.index') }}">Katalog kambing</a><span>/</span><span>{{ $goat->tag_number }}</span></div>
    <section class="animal-hero">
        <div class="animal-gallery" data-image-gallery>
            <div class="animal-photo">
                @if ($goat->photos->isNotEmpty())
                    @php($firstPhoto = $goat->photos->first())
                    <img data-gallery-main src="{{ $firstPhoto->photo_url }}" alt="{{ $firstPhoto->caption ?: 'Foto '.$goat->display_name }}" fetchpriority="high">
                @elseif ($goat->photo_url)
                    <img data-gallery-main src="{{ $goat->photo_url }}" alt="Foto {{ $goat->display_name }}" fetchpriority="high">
                @else<span class="image-placeholder" aria-hidden="true">✳</span>@endif
                <span class="status-pill status-{{ $goat->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Sedang di-booking', 'sold' => 'Sudah terjual'][$goat->status] ?? $goat->status }}</span>
            </div>
            @if ($goat->photos->count() > 1)
                <div class="animal-gallery-thumbnails" role="group" aria-label="Pilih foto {{ $goat->display_name }}">
                    @foreach ($goat->photos as $index => $photo)
                        <button class="animal-gallery-thumbnail" type="button" data-gallery-thumbnail data-image-url="{{ $photo->photo_url }}" data-image-alt="{{ $photo->caption ?: 'Foto '.$goat->display_name }}" data-image-caption="{{ $photo->caption }}" aria-label="Tampilkan foto {{ $index + 1 }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $photo->photo_url }}" alt="" loading="lazy"></button>
                    @endforeach
                </div>
                <p class="animal-gallery-caption" data-gallery-caption aria-live="polite" {{ $firstPhoto->caption ? '' : 'hidden' }}>{{ $firstPhoto->caption }}</p>
            @endif
        </div>
        <div class="animal-intro">
            <p class="eyebrow eyebrow-green">PROFIL KAMBING KURBAN · TAG {{ $goat->tag_number }}</p>
            <h1>{{ $goat->display_name }}</h1>
            <p class="animal-breed">{{ $goat->breed }} <span>·</span> {{ ucfirst($goat->gender) }}</p>
            <p class="animal-description">{{ $goat->description ?: 'Profil individu dan riwayat pemeliharaan kambing ini dicatat untuk membantu calon pembeli memilih dengan yakin.' }}</p>
            <div class="animal-price-card"><div><span class="field-label">HARGA KURBAN</span><strong class="price price-large">{{ $goat->price_range_label }}</strong></div>@if ($goat->status === 'available')<a class="button button-negotiate" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">NEGO VIA WHATSAPP <span aria-hidden="true">↗</span></a>@elseif ($goat->status === 'booked')<span class="sold-note">Kambing sedang dalam proses booking</span>@else<span class="sold-note">Kambing ini sudah terjual</span>@endif</div>
        </div>
    </section>

    <section class="detail-section">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">DATA INDIVIDU</p><h2>Kenali kambingnya</h2></div><span class="section-note">Profil tag {{ $goat->tag_number }}</span></div>
        <div class="detail-grid">
            <article class="detail-card"><span class="field-label">NOMOR TAG</span><strong>{{ $goat->tag_number }}</strong></article>
            <article class="detail-card"><span class="field-label">RAS</span><strong>{{ $goat->breed }}</strong></article>
            <article class="detail-card"><span class="field-label">JENIS KELAMIN</span><strong>{{ ucfirst($goat->gender) }}</strong></article>
            <article class="detail-card"><span class="field-label">UMUR</span><strong>{{ $goat->age_label ?? 'Belum dicatat' }}</strong></article>
            <article class="detail-card"><span class="field-label">MASUK PETERNAKAN</span><strong>{{ $goat->arrived_at->format('d/m/Y') }}</strong></article>
            <article class="detail-card detail-card-highlight"><span class="field-label">BOBOT TERKINI</span><strong>{{ $goat->current_weight ? number_format((float) $goat->current_weight, 1, ',', '.') : '—' }} kg</strong></article>
        </div>
    </section>

    <section class="history-section">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">CATATAN PEMELIHARAAN</p><h2>Riwayat bobot</h2></div><span class="result-count">{{ $goat->weightLogs->count() }} kali timbang</span></div>
        @if ($goat->weightLogs->isNotEmpty())
            <div class="weight-chart-card">
                <div class="weight-chart-heading">
                    <div><span class="field-label">PERKEMBANGAN BOBOT</span><p>Grafik berdasarkan {{ $chartLogs->count() }} kali penimbangan</p></div>
                    @if ($chartChange !== null)
                        <strong class="weight-chart-change {{ $chartChange >= 0 ? 'weight-change-up' : 'weight-change-down' }}">{{ $chartChange >= 0 ? '+' : '' }}{{ number_format($chartChange, 1, ',', '.') }} kg</strong>
                    @endif
                </div>
                <div class="weight-chart-scroll">
                    <svg class="weight-chart-svg" viewBox="0 0 760 210" role="img" aria-label="Grafik riwayat bobot {{ $goat->display_name }}">
                        <line class="weight-chart-gridline" x1="30" y1="35" x2="730" y2="35"></line>
                        <line class="weight-chart-gridline" x1="30" y1="95" x2="730" y2="95"></line>
                        <line class="weight-chart-gridline" x1="30" y1="155" x2="730" y2="155"></line>
                        @if ($chartPoints->count() > 1)
                            <polyline class="weight-chart-line" points="{{ $chartLine }}"></polyline>
                        @endif
                        @foreach ($chartPoints as $point)
                            <circle class="weight-chart-point" cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="5">
                                <title>{{ $point['date'] }}: {{ number_format($point['weight'], 1, ',', '.') }} kg</title>
                            </circle>
                        @endforeach
                        @foreach ($chartPoints as $index => $point)
                            @if ($chartPoints->count() <= 5 || in_array($index, [0, (int) floor(($chartPoints->count() - 1) / 2), $chartPoints->count() - 1], true))
                                <text class="weight-chart-date" x="{{ $point['x'] }}" y="190" text-anchor="middle">{{ $point['date'] }}</text>
                            @endif
                        @endforeach
                    </svg>
                </div>
            </div>
            <div class="history-list">
                @foreach ($goat->weightLogs as $log)
                    <article class="history-card">
                        <span class="history-marker" aria-hidden="true">↗</span>
                        <div class="history-main">
                            <div class="history-card-heading"><strong>{{ number_format((float) $log->weight_kg, 1, ',', '.') }} kg</strong><time>{{ $log->weighed_at->format('d/m/Y') }}</time></div>
                            @if ($log->note)<p>{{ $log->note }}</p>@endif
                            @if ($log->youtube_embed_url)
                                <div class="video-frame"><iframe src="{{ $log->youtube_embed_url }}" title="Video penimbangan {{ $goat->display_name }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p class="empty-inline">Riwayat penimbangan belum tersedia.</p>
        @endif
    </section>

    <section class="history-section care-section">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">KESEHATAN & PERAWATAN</p><h2>Catatan perawatan</h2></div><span class="result-count">{{ $goat->healthRecords->count() }} catatan</span></div>
        @if ($goat->healthRecords->isNotEmpty())
            <div class="care-grid">
                @foreach ($goat->healthRecords as $record)
                    <article class="care-card">
                        <div class="care-card-top"><span class="category-pill">{{ ['illness' => 'Kesehatan', 'vaccination' => 'Vaksinasi', 'medication' => 'Pengobatan', 'care' => 'Perawatan'][$record->category] ?? 'Perawatan' }}</span><time>{{ $record->recorded_at->format('d/m/Y') }}</time></div>
                        <h3>{{ $record->title }}</h3>
                        @if ($record->description)<p>{{ $record->description }}</p>@endif
                        @if ($record->youtube_embed_url)
                            <div class="video-frame"><iframe src="{{ $record->youtube_embed_url }}" title="Video {{ $record->title }}" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <p class="empty-inline">Belum ada catatan kesehatan atau perawatan.</p>
        @endif
    </section>
    <div class="profile-footnote"><span>✳</span> Dedy Jaya Farm · Riwayat kambing ini mengikuti identitas individunya.</div>
@endsection
