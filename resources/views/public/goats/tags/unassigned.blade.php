@extends('layouts.app')

@section('title', 'QR kambing sedang disiapkan')

@section('content')
    <section class="tag-unassigned">
        <div class="tag-unassigned-mark" aria-hidden="true">✳</div>
        <p class="eyebrow eyebrow-green">QR KAMBING {{ $tag->code }}</p>
        <h1>Tag sedang disiapkan.</h1>
        <p>QR ini belum dipasangkan ke kambing. Setelah admin memasangkan tag, pemindaian URL yang sama akan membuka profil kambing.</p>
        <a class="button button-dark" href="{{ route('goats.index') }}">Lihat katalog kambing</a>
    </section>
@endsection
