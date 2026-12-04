@extends('layouts.app')

@section('title', 'Kelola '.$goat->display_name)

@section('content')
    <div class="breadcrumbs"><a href="{{ route('admin.goats.index') }}">Data kambing</a><span>/</span><span>{{ $goat->tag_number }}</span></div>
    <section class="admin-cow-header">
        <div class="admin-cow-photo">@if ($goat->photo_url)<img src="{{ $goat->photo_url }}" alt="Foto {{ $goat->display_name }}">@else<span class="image-placeholder" aria-hidden="true">✳</span>@endif</div>
        <div class="admin-cow-summary">
            <p class="eyebrow eyebrow-green">TAG {{ $goat->tag_number }} · KAMBING KURBAN</p>
            <h1>{{ $goat->display_name }}</h1>
            <p class="muted">{{ $goat->breed }} · {{ ucfirst($goat->gender) }} · Masuk {{ $goat->arrived_at->format('d/m/Y') }}</p>
            <div class="admin-cow-actions">
                <a class="button button-outline" href="{{ route('admin.goats.edit', $goat) }}">Edit data</a>
                <a class="button button-outline" href="{{ route('goats.show', $goat->slug) }}" target="_blank" rel="noopener noreferrer">Lihat profil publik ↗</a>
                <span class="status-pill status-{{ $goat->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Terjual'][$goat->status] ?? $goat->status }}</span>
            </div>
        </div>
    </section>

    <section class="qr-panel">
        <div>
            <p class="eyebrow eyebrow-green">IDENTITAS QR KAMBING</p><h2>QR untuk tag fisik</h2>
            @if ($goat->currentTag)
                <p>Tag {{ $goat->currentTag->code }} mengarah ke profil kambing ini. Saat kambing terjual, QR dilepas dan dapat digunakan ulang.</p>
                <code>{{ \App\Support\GoatPublicUrl::forTag($goat->currentTag) }}</code>
            @elseif ($goat->status === 'sold')
                <p>QR sudah dilepas dan siap dipasangkan ke kambing lain.</p>
            @else
                <p>Kambing ini belum memiliki tag QR. Pasangkan QR fisik dari daftar tag tersedia.</p>
            @endif
        </div>
        @if ($goat->currentTag)
            <div class="qr-actions">
                <a class="button button-dark" href="{{ route('admin.goat-tags.qr.svg', $goat->currentTag->code) }}">Unduh SVG</a>
                <a class="button button-outline" href="{{ route('admin.goat-tags.qr.png', $goat->currentTag->code) }}">Unduh PNG</a>
            </div>
        @endif
    </section>

    @if ($goat->status !== 'sold')
        <section class="transaction-grid">
            @if ($goat->status === 'available')
                <article class="admin-panel">
                    <div class="section-heading"><div><p class="eyebrow eyebrow-green">PEMESANAN KURBAN</p><h2>Booking kambing</h2></div></div>
                    <form method="POST" action="{{ route('admin.goats.bookings.store', $goat) }}" class="stack-form compact-form">
                        @csrf
                        <label>Nama pembeli<input name="buyer_name" maxlength="150" required value="{{ old('buyer_name') }}"></label>
                        <label>Alamat<textarea name="buyer_address" rows="2" maxlength="3000" required>{{ old('buyer_address') }}</textarea></label>
                        <label>Nomor WhatsApp<input name="buyer_whatsapp" maxlength="30" required value="{{ old('buyer_whatsapp') }}"></label>
                        <label>Nominal DP (Rp)<input type="number" name="down_payment" min="1" step="1" required value="{{ old('down_payment') }}"></label>
                        <button class="button button-dark" type="submit">Simpan booking</button>
                    </form>
                </article>
            @else
                <article class="admin-panel booking-current">
                    <div class="section-heading"><div><p class="eyebrow eyebrow-green">BOOKING AKTIF · {{ $goat->activeBooking?->booked_at?->format('d/m/Y') }}</p><h2>{{ $goat->activeBooking?->buyer_name }}</h2></div></div>
                    @if ($goat->activeBooking)
                        <dl class="transaction-details">
                            <div><dt>Alamat</dt><dd>{{ $goat->activeBooking->buyer_address }}</dd></div>
                            <div><dt>WhatsApp</dt><dd>{{ $goat->activeBooking->buyer_whatsapp }}</dd></div>
                            <div><dt>DP</dt><dd>Rp {{ number_format($goat->activeBooking->down_payment, 0, ',', '.') }}</dd></div>
                        </dl>
                        <form method="POST" action="{{ route('admin.goats.bookings.cancel', $goat) }}" onsubmit="return confirm('Batalkan booking? Data tetap diarsipkan, kambing kembali tersedia dan QR tetap terpasang.')">@csrf @method('PATCH')<button class="button button-danger" type="submit">Batalkan booking</button></form>
                    @endif
                </article>
            @endif
            <article class="admin-panel">
                <div class="section-heading"><div><p class="eyebrow eyebrow-green">PENJUALAN KURBAN</p><h2>Catat transaksi terjual</h2></div></div>
                <form method="POST" action="{{ route('admin.goats.sold', $goat) }}" class="stack-form compact-form" onsubmit="return confirm('Simpan penjualan kambing? Status menjadi terjual dan QR dilepas.')">
                    @csrf
                    <label>Nama pembeli<input name="buyer_name" maxlength="150" required value="{{ old('buyer_name', $goat->activeBooking?->buyer_name) }}"></label>
                    <label>Alamat<textarea name="buyer_address" rows="2" maxlength="3000" required>{{ old('buyer_address', $goat->activeBooking?->buyer_address) }}</textarea></label>
                    <label>Nomor WhatsApp<input name="buyer_whatsapp" maxlength="30" required value="{{ old('buyer_whatsapp', $goat->activeBooking?->buyer_whatsapp) }}"></label>
                    <label>Nominal jual akhir (Rp)<input type="number" name="sale_amount" min="1" step="1" required value="{{ old('sale_amount') }}"></label>
                    <button class="button button-danger" type="submit">Simpan penjualan</button>
                </form>
            </article>
        </section>
    @elseif ($goat->sale)
        <section class="admin-panel sale-summary">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">HISTORI PENJUALAN · {{ $goat->sale->sold_at->format('d/m/Y H:i') }}</p><h2>Data pembeli</h2></div><strong>Rp {{ number_format($goat->sale->sale_amount, 0, ',', '.') }}</strong></div>
            <dl class="transaction-details"><div><dt>Nama pembeli</dt><dd>{{ $goat->sale->buyer_name }}</dd></div><div><dt>Alamat</dt><dd>{{ $goat->sale->buyer_address }}</dd></div><div><dt>WhatsApp</dt><dd>{{ $goat->sale->buyer_whatsapp }}</dd></div></dl>
        </section>
    @endif

    @if ($goat->bookings->isNotEmpty())
        <section class="admin-panel booking-history-panel">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">ARSIP PEMESANAN</p><h2>Riwayat booking</h2></div></div>
            <div class="admin-record-list">
                @foreach ($goat->bookings as $booking)
                    <article class="admin-record"><div><strong>{{ $booking->buyer_name }} · DP Rp {{ number_format($booking->down_payment, 0, ',', '.') }}</strong><span>{{ $booking->booked_at->format('d/m/Y H:i') }} · {{ $booking->cancelled_at ? 'Dibatalkan '.$booking->cancelled_at->format('d/m/Y') : ($booking->converted_to_sale_at ? 'Dilanjutkan ke penjualan' : 'Aktif') }}</span></div><span>{{ $booking->buyer_whatsapp }}</span></article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($goat->status === 'available' && $reusableTags->isNotEmpty())
        <section class="tag-assignment-panel">
            <div><p class="eyebrow eyebrow-green">PENGGANTIAN TAG</p><h2>Pasangkan QR kambing</h2><p>Tag terjual dapat dipasangkan ulang tanpa mencetak QR baru.</p></div>
            <form method="POST" action="{{ route('admin.goats.tag.assign', $goat) }}" class="tag-assignment-form">@csrf<label for="goat-tag-id">QR tersedia</label><div><select id="goat-tag-id" name="tag_id" required><option value="">Pilih tag fisik</option>@foreach ($reusableTags as $tag)<option value="{{ $tag->id }}">{{ $tag->code }}{{ $tag->goat_id ? ' · dari kambing terjual' : ' · tersedia' }}</option>@endforeach</select><button class="button button-dark" type="submit">Pasangkan QR</button></div></form>
        </section>
    @endif

    <div class="admin-history-grid">
        <section class="admin-panel">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">PERTUMBUHAN</p><h2>Catat penimbangan</h2></div></div>
            <form method="POST" action="{{ route('admin.goats.weights.store', $goat) }}" class="stack-form compact-form">
                @csrf
                <div class="form-grid">
                    <label><span class="label-caption">Tanggal <span class="required">*</span></span><input type="date" name="weighed_at" value="{{ old('weighed_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></label>
                    <label><span class="label-caption">Bobot (kg) <span class="required">*</span></span><input type="number" name="weight_kg" min="1" max="500" step="0.1" required></label>
                    <label class="form-span">Catatan<input name="note" maxlength="2000" placeholder="Opsional"></label>
                    <label class="form-span">Video YouTube<input type="url" name="youtube_url" maxlength="255" placeholder="https://youtu.be/..."><small>Tempel tautan video penimbangan.</small></label>
                </div>
                <button class="button button-dark" type="submit">Simpan bobot</button>
            </form>
            <div class="admin-record-list">
                @forelse ($goat->weightLogs as $log)
                    <article class="admin-record"><div><strong>{{ number_format((float) $log->weight_kg, 1, ',', '.') }} kg</strong><span>{{ $log->weighed_at->format('d/m/Y') }}{{ $log->note ? ' · '.$log->note : '' }}</span></div><form method="POST" action="{{ route('admin.goats.weights.destroy', [$goat, $log->id]) }}" onsubmit="return confirm('Hapus catatan bobot?')">@csrf @method('DELETE')<button class="delete-link" type="submit">Hapus</button></form></article>
                @empty<p class="empty-inline">Belum ada catatan penimbangan.</p>@endforelse
            </div>
        </section>
        <section class="admin-panel">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">KESEHATAN & PERAWATAN</p><h2>Tambah catatan</h2></div></div>
            <form method="POST" action="{{ route('admin.goats.health-records.store', $goat) }}" class="stack-form compact-form">
                @csrf
                <div class="form-grid">
                    <label><span class="label-caption">Tanggal <span class="required">*</span></span><input type="date" name="recorded_at" value="{{ old('recorded_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></label>
                    <label><span class="label-caption">Kategori <span class="required">*</span></span><select name="category" required><option value="care">Perawatan</option><option value="illness">Kesehatan / penyakit</option><option value="vaccination">Vaksinasi</option><option value="medication">Pengobatan</option></select></label>
                    <label class="form-span"><span class="label-caption">Judul catatan <span class="required">*</span></span><input name="title" maxlength="150" required></label>
                    <label class="form-span">Keterangan<textarea name="description" rows="3" maxlength="3000"></textarea></label>
                    <label class="form-span">Tautan video YouTube<input type="url" name="youtube_url" maxlength="255" placeholder="https://youtu.be/..."></label>
                </div>
                <button class="button button-dark" type="submit">Simpan riwayat</button>
            </form>
            <div class="admin-record-list">
                @forelse ($goat->healthRecords as $record)
                    <article class="admin-record"><div><strong>{{ $record->title }}</strong><span>{{ $record->recorded_at->format('d/m/Y') }} · {{ ['illness' => 'Kesehatan', 'vaccination' => 'Vaksinasi', 'medication' => 'Pengobatan', 'care' => 'Perawatan'][$record->category] ?? 'Perawatan' }}</span></div><form method="POST" action="{{ route('admin.goats.health-records.destroy', [$goat, $record->id]) }}" onsubmit="return confirm('Hapus catatan perawatan?')">@csrf @method('DELETE')<button class="delete-link" type="submit">Hapus</button></form></article>
                @empty<p class="empty-inline">Belum ada riwayat perawatan.</p>@endforelse
            </div>
        </section>
    </div>
@endsection
