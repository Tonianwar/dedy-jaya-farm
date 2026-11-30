@extends('layouts.app')

@section('title', 'Kelola '.$cow->display_name)

@section('content')
    <div class="breadcrumbs"><a href="{{ route('admin.cows.index') }}">Data sapi</a><span>/</span><span>{{ $cow->tag_number }}</span></div>
    <section class="admin-cow-header">
        <div class="admin-cow-photo">
            @if ($cow->photo_url)<img src="{{ $cow->photo_url }}" alt="Foto {{ $cow->display_name }}">@else<span class="image-placeholder" aria-hidden="true">✳</span>@endif
        </div>
        <div class="admin-cow-summary">
            <p class="eyebrow eyebrow-green">TAG {{ $cow->tag_number }}</p>
            <h1>{{ $cow->display_name }}</h1>
            <p class="muted">{{ $cow->breed }} · {{ ucfirst($cow->gender) }} · Masuk {{ $cow->arrived_at->format('d/m/Y') }}</p>
            <div class="admin-cow-actions">
                <a class="button button-outline" href="{{ route('admin.cows.edit', $cow) }}">Edit data</a>
                <a class="button button-outline" href="{{ \App\Support\CowPublicUrl::for($cow) }}" target="_blank" rel="noopener noreferrer">Lihat halaman publik ↗</a>
                <span class="status-pill status-{{ $cow->status }}">{{ ['available' => 'Tersedia', 'booked' => 'Terbooking', 'sold' => 'Terjual'][$cow->status] ?? $cow->status }}</span>
            </div>
        </div>
    </section>

    <section class="qr-panel">
        <div>
            <p class="eyebrow eyebrow-green">IDENTITAS FISIK YANG DAPAT DIGUNAKAN ULANG</p>
            <h2>QR untuk name tag</h2>
            @if ($cow->currentTag)
                <p>QR ini milik tag <strong>{{ $cow->currentTag->code }}</strong> dan mengarah ke profil sapi ini. Saat transaksi penjualan disimpan, tag otomatis dilepas. Pasangkan ke sapi berikutnya tanpa mencetak ulang.</p>
                <code>{{ \App\Support\CowPublicUrl::forTag($cow->currentTag) }}</code>
            @elseif ($cow->status === 'sold')
                <p>Tag fisik sapi ini sudah dilepas dan siap dipasangkan ke sapi lain. URL profil sapi ini tetap berstatus terjual; pemindaian tag fisik akan menampilkan sapi baru setelah tag dipasangkan ulang.</p>
                @if ($cow->tagAssignments->isNotEmpty() && $cow->tagAssignments->first()->tag)
                    <code>Tag terakhir: {{ $cow->tagAssignments->first()->tag->code }}</code>
                @endif
            @else
                <p>Sapi ini belum memiliki tag QR. Pasangkan tag fisik yang tersedia untuk mengaktifkan pemindaian.</p>
            @endif
        </div>
        @if ($cow->currentTag)
            <div class="qr-actions">
                <a class="button button-dark" href="{{ route('admin.tags.qr.svg', $cow->currentTag->code) }}">Unduh SVG</a>
                <a class="button button-outline" href="{{ route('admin.tags.qr.png', $cow->currentTag->code) }}">Unduh PNG</a>
            </div>
        @endif
    </section>

    @if ($cow->status !== 'sold')
        <section class="transaction-grid">
            @if ($cow->status === 'available')
                <article class="admin-panel">
                    <div class="section-heading"><div><p class="eyebrow eyebrow-green">PEMESANAN</p><h2>Booking sapi</h2></div></div>
                    <form method="POST" action="{{ route('admin.cows.bookings.store', $cow) }}" class="stack-form compact-form">
                        @csrf
                        <label>Nama pembeli<input name="buyer_name" maxlength="150" required value="{{ old('buyer_name') }}"></label>
                        <label>Alamat<textarea name="buyer_address" rows="2" maxlength="3000" required>{{ old('buyer_address') }}</textarea></label>
                        <label>Nomor WhatsApp<input name="buyer_whatsapp" maxlength="30" required value="{{ old('buyer_whatsapp') }}" placeholder="08xx atau 628xx"></label>
                        <label>Nominal DP (Rp)<input type="number" name="down_payment" min="1" step="1" required value="{{ old('down_payment') }}"></label>
                        <button class="button button-dark" type="submit">Simpan booking</button>
                    </form>
                </article>
            @else
                <article class="admin-panel booking-current">
                    <div class="section-heading"><div><p class="eyebrow eyebrow-green">BOOKING AKTIF · {{ $cow->activeBooking?->booked_at?->format('d/m/Y') }}</p><h2>{{ $cow->activeBooking?->buyer_name }}</h2></div></div>
                    @if ($cow->activeBooking)
                        <dl class="transaction-details">
                            <div><dt>Alamat</dt><dd>{{ $cow->activeBooking->buyer_address }}</dd></div>
                            <div><dt>WhatsApp</dt><dd>{{ $cow->activeBooking->buyer_whatsapp }}</dd></div>
                            <div><dt>DP</dt><dd>Rp {{ number_format($cow->activeBooking->down_payment, 0, ',', '.') }}</dd></div>
                        </dl>
                        <form method="POST" action="{{ route('admin.cows.bookings.cancel', $cow) }}" onsubmit="return confirm('Batalkan booking? Data booking tetap disimpan di riwayat, sapi kembali tersedia dan QR tetap terpasang.')">
                            @csrf @method('PATCH')
                            <button class="button button-danger" type="submit">Batalkan booking</button>
                        </form>
                    @endif
                </article>
            @endif
            <article class="admin-panel">
                <div class="section-heading"><div><p class="eyebrow eyebrow-green">PENJUALAN</p><h2>Catat transaksi terjual</h2></div></div>
                <form method="POST" action="{{ route('admin.cows.sold', $cow) }}" class="stack-form compact-form" onsubmit="return confirm('Simpan penjualan? Setelah transaksi dicatat sapi tidak tampil di katalog dan QR akan dilepas.')">
                    @csrf @method('PATCH')
                    <label>Nama pembeli<input name="buyer_name" maxlength="150" required value="{{ old('buyer_name', $cow->activeBooking?->buyer_name) }}"></label>
                    <label>Alamat<textarea name="buyer_address" rows="2" maxlength="3000" required>{{ old('buyer_address', $cow->activeBooking?->buyer_address) }}</textarea></label>
                    <label>Nomor WhatsApp<input name="buyer_whatsapp" maxlength="30" required value="{{ old('buyer_whatsapp', $cow->activeBooking?->buyer_whatsapp) }}"></label>
                    <label>Nominal jual akhir (Rp)<input type="number" name="sale_amount" min="1" step="1" required value="{{ old('sale_amount') }}"></label>
                    <button class="button button-danger" type="submit">Simpan penjualan</button>
                </form>
            </article>
        </section>
    @elseif ($cow->sale)
        <section class="admin-panel sale-summary">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">HISTORI PENJUALAN · {{ $cow->sale->sold_at->format('d/m/Y H:i') }}</p><h2>Data pembeli</h2></div><strong>Rp {{ number_format($cow->sale->sale_amount, 0, ',', '.') }}</strong></div>
            <dl class="transaction-details">
                <div><dt>Nama pembeli</dt><dd>{{ $cow->sale->buyer_name }}</dd></div>
                <div><dt>Alamat</dt><dd>{{ $cow->sale->buyer_address }}</dd></div>
                <div><dt>WhatsApp</dt><dd>{{ $cow->sale->buyer_whatsapp }}</dd></div>
            </dl>
        </section>
    @endif

    @if ($cow->bookings->isNotEmpty())
        <section class="admin-panel booking-history-panel">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">ARSIP PEMESANAN</p><h2>Riwayat booking</h2></div></div>
            <div class="admin-record-list">
                @foreach ($cow->bookings as $booking)
                    <article class="admin-record">
                        <div>
                            <strong>{{ $booking->buyer_name }} · DP Rp {{ number_format($booking->down_payment, 0, ',', '.') }}</strong>
                            <span>{{ $booking->booked_at->format('d/m/Y H:i') }} · {{ $booking->cancelled_at ? 'Dibatalkan '.$booking->cancelled_at->format('d/m/Y') : ($booking->converted_to_sale_at ? 'Dilanjutkan ke penjualan' : 'Aktif') }}</span>
                        </div>
                        <span>{{ $booking->buyer_whatsapp }}</span>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($cow->status === 'available' && $reusableTags->isNotEmpty())
        <section class="tag-assignment-panel">
            <div><p class="eyebrow eyebrow-green">PENGGANTIAN TAG</p><h2>Pasangkan QR fisik yang sudah ada</h2><p>Pilih tag tanpa mencetak ulang. Jika dipasangkan ke sapi ini, QR lama otomatis dialihkan ke profil barunya.</p></div>
            <form method="POST" action="{{ route('admin.cows.tag.assign', $cow) }}" class="tag-assignment-form">
                @csrf
                <label for="tag_id">QR siap digunakan kembali</label>
                <div>
                    <select id="tag_id" name="tag_id" required>
                        <option value="">Pilih tag fisik</option>
                        @foreach ($reusableTags as $tag)
                            <option value="{{ $tag->id }}">{{ $tag->code }}{{ $tag->cow_id ? ' · dari sapi terjual' : ' · tersedia' }}</option>
                        @endforeach
                    </select>
                    <button class="button button-dark" type="submit">Pasangkan QR</button>
                </div>
            </form>
        </section>
    @endif

    <div class="admin-history-grid">
        <section class="admin-panel">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">PERTUMBUHAN</p><h2>Catat penimbangan</h2></div></div>
            <form method="POST" action="{{ route('admin.cows.weights.store', $cow) }}" class="stack-form compact-form">
                @csrf
                <div class="form-grid">
                    <label><span class="label-caption">Tanggal <span class="required">*</span></span><input type="date" name="weighed_at" value="{{ old('weighed_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></label>
                    <label><span class="label-caption">Bobot (kg) <span class="required">*</span></span><input type="number" name="weight_kg" min="1" max="2000" step="0.1" required></label>
                    <label class="form-span">Catatan<input name="note" maxlength="2000" placeholder="Opsional"></label>
                    <label class="form-span">Video YouTube<input type="url" name="youtube_url" maxlength="255" placeholder="https://youtu.be/..."><small>Tempel tautan YouTube biasa. Video otomatis ditampilkan langsung di profil sapi.</small></label>
                </div>
                <button class="button button-dark" type="submit">Simpan bobot</button>
            </form>
            <div class="admin-record-list">
                @forelse ($cow->weightLogs as $log)
                    <article class="admin-record">
                        <div><strong>{{ number_format((float) $log->weight_kg, 1, ',', '.') }} kg</strong><span>{{ $log->weighed_at->format('d/m/Y') }}{{ $log->note ? ' · '.$log->note : '' }}</span></div>
                        <form method="POST" action="{{ route('admin.cows.weights.destroy', [$cow, $log]) }}" onsubmit="return confirm('Hapus catatan penimbangan ini?')">@csrf @method('DELETE')<button class="delete-link" type="submit">Hapus</button></form>
                    </article>
                @empty
                    <p class="empty-inline">Belum ada penimbangan.</p>
                @endforelse
            </div>
        </section>

        <section class="admin-panel">
            <div class="section-heading"><div><p class="eyebrow eyebrow-green">KESEHATAN & PERAWATAN</p><h2>Tambah catatan</h2></div></div>
            <form method="POST" action="{{ route('admin.cows.health-records.store', $cow) }}" class="stack-form compact-form">
                @csrf
                <div class="form-grid">
                    <label><span class="label-caption">Tanggal <span class="required">*</span></span><input type="date" name="recorded_at" value="{{ old('recorded_at', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></label>
                    <label><span class="label-caption">Kategori <span class="required">*</span></span>
                        <select name="category" required>
                            <option value="care">Perawatan</option>
                            <option value="illness">Kesehatan / penyakit</option>
                            <option value="vaccination">Vaksinasi</option>
                            <option value="medication">Pengobatan</option>
                        </select>
                    </label>
                    <label class="form-span"><span class="label-caption">Judul catatan <span class="required">*</span></span><input name="title" maxlength="150" required placeholder="Contoh: Vaksinasi PMK"></label>
                    <label class="form-span">Keterangan<textarea name="description" rows="3" maxlength="3000" placeholder="Catatan tindakan, obat, atau kondisi sapi"></textarea></label>
                    <label class="form-span">Tautan video YouTube<input type="url" name="youtube_url" maxlength="255" placeholder="https://youtu.be/..."><small>Tempel tautan YouTube biasa. Video otomatis ditampilkan langsung di profil sapi; unggah video langsung tidak tersedia.</small></label>
                </div>
                <button class="button button-dark" type="submit">Simpan riwayat</button>
            </form>
            <div class="admin-record-list">
                @forelse ($cow->healthRecords as $record)
                    <article class="admin-record">
                        <div><strong>{{ $record->title }}</strong><span>{{ $record->recorded_at->format('d/m/Y') }} · {{ ['illness' => 'Kesehatan', 'vaccination' => 'Vaksinasi', 'medication' => 'Pengobatan', 'care' => 'Perawatan'][$record->category] ?? 'Perawatan' }}</span></div>
                        <form method="POST" action="{{ route('admin.cows.health-records.destroy', [$cow, $record]) }}" onsubmit="return confirm('Hapus riwayat ini?')">@csrf @method('DELETE')<button class="delete-link" type="submit">Hapus</button></form>
                    </article>
                @empty
                    <p class="empty-inline">Belum ada riwayat perawatan.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
