@extends('layouts.app')

@section('title', 'QR kambing')

@section('content')
    <section class="admin-heading">
        <div><p class="eyebrow eyebrow-green">IDENTITAS QR YANG DAPAT DIGUNAKAN ULANG</p><h1>QR kambing</h1><p class="muted">Tag QR kambing dikelola terpisah dari QR sapi.</p></div>
        <a class="button button-outline" href="{{ route('admin.goats.index') }}">Data kambing</a>
    </section>
    <section class="admin-panel">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">BUAT IDENTITAS QR</p><h2>Generate QR baru</h2></div></div>
        <form method="POST" action="{{ route('admin.goat-tags.store') }}" class="tag-create-form">
            @csrf
            <label><span class="label-caption">Kode QR <span class="required">*</span></span><input name="code" value="{{ old('code') }}" maxlength="40" required placeholder="Contoh: DJK-0001"></label>
            <p class="muted">QR membuka URL tetap. Setelah kambing terjual, tag dapat dipasangkan ulang ke kambing berikutnya.</p>
            <button class="button button-dark" type="submit">Buat QR kambing</button>
        </form>
    </section>
    <section class="admin-panel tag-list-panel">
        <div class="section-heading"><div><p class="eyebrow eyebrow-green">INVENTARIS TAG</p><h2>Daftar QR kambing</h2></div><span class="result-count">{{ $tags->total() }} QR</span></div>
        @if ($tags->isNotEmpty())
            <div class="table-wrap"><table>
                <thead><tr><th>Kode / URL QR</th><th>Kambing terpasang</th><th>Pemakaian</th><th>Unduh</th></tr></thead>
                <tbody>
                    @foreach ($tags as $tag)
                        <tr>
                            <td><strong>{{ $tag->code }}</strong><small><a href="{{ \App\Support\GoatPublicUrl::forTag($tag) }}" target="_blank" rel="noopener noreferrer">Buka QR ↗</a></small></td>
                            <td>@if ($tag->goat)<a href="{{ route('admin.goats.show', $tag->goat) }}">{{ $tag->goat->display_name }}</a><small>{{ $tag->goat->tag_number }} · {{ $tag->goat->status }}</small>@else<span class="status-pill status-sold">Belum dipasangkan</span>@endif</td>
                            <td>{{ $tag->assignments_count }} kali</td>
                            <td><div class="tag-download-actions"><a class="text-link" href="{{ route('admin.goat-tags.qr.svg', $tag->code) }}">SVG</a><a class="text-link" href="{{ route('admin.goat-tags.qr.png', $tag->code) }}">PNG</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <div class="pagination-wrap">{{ $tags->links() }}</div>
        @else
            <div class="empty-state empty-state-small"><h3>Belum ada QR kambing</h3><p>Buat QR di atas, lalu pasangkan melalui halaman kelola kambing.</p></div>
        @endif
    </section>
@endsection
