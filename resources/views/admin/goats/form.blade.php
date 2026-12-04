@extends('layouts.app')

@php($editing = $goat->exists)

@section('title', $editing ? 'Edit data kambing' : 'Tambah kambing kurban')

@section('content')
    <div class="breadcrumbs"><a href="{{ route('admin.goats.index') }}">Data kambing</a><span>/</span><span>{{ $editing ? 'Edit' : 'Tambah baru' }}</span></div>
    <section class="form-page">
        <div class="form-heading"><p class="eyebrow eyebrow-green">IDENTITAS INDIVIDU</p><h1>{{ $editing ? 'Perbarui data kambing' : 'Catat kambing kurban baru' }}</h1><p class="muted">Setiap kambing tercatat sebagai individu dengan harga, foto, bobot, dan riwayat perawatan sendiri.</p></div>
        <form method="POST" action="{{ $editing ? route('admin.goats.update', $goat) : route('admin.goats.store') }}" enctype="multipart/form-data" class="form-card">
            @csrf
            @if ($editing) @method('PUT') @endif
            <div class="form-grid">
                <label><span class="label-caption">Nomor tag <span class="required">*</span></span><input name="tag_number" value="{{ old('tag_number', $goat->tag_number) }}" maxlength="80" required placeholder="Contoh: DJK-0001"></label>
                <label>Nama panggilan<input name="name" value="{{ old('name', $goat->name) }}" maxlength="100" placeholder="Opsional"></label>
                <label><span class="label-caption">Ras kambing <span class="required">*</span></span><input name="breed" value="{{ old('breed', $goat->breed) }}" maxlength="100" required placeholder="Contoh: Etawa"></label>
                <label><span class="label-caption">Jenis kelamin <span class="required">*</span></span><select name="gender" required><option value="">Pilih jenis kelamin</option><option value="jantan" @selected(old('gender', $goat->gender) === 'jantan')>Jantan</option><option value="betina" @selected(old('gender', $goat->gender) === 'betina')>Betina</option></select></label>
                <label>Tanggal lahir<input type="date" name="birth_date" value="{{ old('birth_date', $goat->birth_date?->format('Y-m-d')) }}" max="{{ now()->toDateString() }}"></label>
                <label><span class="label-caption">Tanggal masuk kandang <span class="required">*</span></span><input type="date" name="arrived_at" value="{{ old('arrived_at', $goat->arrived_at?->format('Y-m-d') ?? now()->toDateString()) }}" max="{{ now()->toDateString() }}" required></label>
                <label>Harga minimum (Rp)<input type="number" name="price_min" value="{{ old('price_min', $goat->price_min ?? $goat->price) }}" min="0" step="1" placeholder="Opsional"></label>
                <label>Harga maksimum (Rp)<input type="number" name="price_max" value="{{ old('price_max', $goat->price_max ?? $goat->price) }}" min="0" step="1" placeholder="Isi jika memakai rentang"></label>
                @unless ($editing)
                    <label>Bobot awal (kg)<input type="number" name="initial_weight_kg" value="{{ old('initial_weight_kg') }}" min="1" max="500" step="0.1" placeholder="Opsional"></label>
                    <label class="form-span">QR kambing (opsional)<select name="goat_tag_id"><option value="">Pasangkan nanti dari menu QR kambing</option>@foreach ($reusableTags as $tag)<option value="{{ $tag->id }}" @selected(old('goat_tag_id', request('goat_tag_id')) == $tag->id)>{{ $tag->code }} · belum digunakan</option>@endforeach</select></label>
                @endunless
                <label class="form-span">Foto kambing (bisa pilih beberapa)<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple><small>Maksimal 10 foto · JPG, PNG, atau WebP · setiap foto maksimal 8 MB</small></label>
                @if ($editing && $goat->photos->isNotEmpty())
                    <div class="form-span photo-management"><strong>Foto tersimpan</strong><div class="photo-management-grid">@foreach ($goat->photos as $photo)<label><img src="{{ $photo->photo_url }}" alt="Foto {{ $goat->display_name }}"><span><input type="checkbox" name="remove_photos[]" value="{{ $photo->id }}"> Hapus foto</span></label>@endforeach</div></div>
                @endif
                <label class="form-span">Catatan profil<textarea name="description" rows="4" maxlength="5000">{{ old('description', $goat->description) }}</textarea></label>
            </div>
            <div class="form-actions"><a class="button button-outline" href="{{ $editing ? route('admin.goats.show', $goat) : route('admin.goats.index') }}">Batal</a><button class="button button-dark" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan kambing' }}</button></div>
        </form>
    </section>
@endsection
