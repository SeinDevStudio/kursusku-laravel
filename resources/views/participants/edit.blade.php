@extends('layouts.app')

@section('title', 'Edit Peserta: ' . $participant->name . ' - KursusKu')

@section('content')
<section class="courses-hero-compact">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 col-12">
                <span class="badge-kursusku-red mb-2 d-inline-block">Manajemen Peserta</span>
                <h1 class="courses-hero-compact-title">
                    Edit Peserta: <span>{{ $participant->name }}</span>
                </h1>
                <p class="courses-hero-compact-desc">
                    Perbarui informasi kontak atau foto profil peserta.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="courses-content-wrapper">
    <div class="container">
        <div class="create-course-container">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h4 fw-bold text-dark mb-0">Perbarui Data Peserta</h2>
                <a href="{{ route('participants.show', $participant) }}" class="btn-secondary-clean py-2 px-3">Kembali</a>
            </div>

            @if ($errors->any())
                <div class="alert alert-kursusku-danger mb-4" role="alert">
                    <strong>Terdapat kesalahan pada input:</strong>
                    <ul class="mb-0 mt-1 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="create-form-card">
                <form method="POST" action="{{ route('participants.update', $participant) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="row g-4">
                        <div class="col-12 d-flex align-items-center gap-3 pb-3 border-bottom">
                            @if ($participant->photo)
                                <img src="{{ route('participants.photo', $participant) }}" alt="Foto {{ $participant->name }}" class="rounded-circle object-fit-cover border js-avatar-preview" style="width: 72px; height: 72px;">
                                <div class="dashboard-avatar-fallback js-avatar-fallback d-none" style="width: 72px; height: 72px; font-size: 1.35rem;">{{ $participant->initials }}</div>
                            @else
                                <img src="" alt="Preview Foto" class="rounded-circle object-fit-cover border js-avatar-preview d-none" style="width: 72px; height: 72px;">
                                <div class="dashboard-avatar-fallback js-avatar-fallback" style="width: 72px; height: 72px; font-size: 1.35rem;">{{ $participant->initials }}</div>
                            @endif

                            <div class="flex-grow-1">
                                <label for="photo" class="form-label fw-semibold mb-1">Ganti Foto Peserta (Opsional)</label>
                                <input type="file" name="photo" id="photo" accept=".jpg,.jpeg,.png,.webp" class="form-control js-avatar-input @error('photo') is-invalid @enderror">
                                <div class="form-text">Kosongkan jika tidak ingin mengganti foto. Format: JPG, JPEG, PNG, WEBP (maks. 2 MB).</div>
                                @error('photo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="name" class="form-label fw-semibold">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" value="{{ old('name', $participant->name) }}" class="form-control @error('name') is-invalid @enderror" maxlength="100" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="email" class="form-label fw-semibold">Alamat Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="email" value="{{ old('email', $participant->email) }}" class="form-control @error('email') is-invalid @enderror" maxlength="120" required>
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label fw-semibold">Nomor HP</label>
                            <input type="text" name="phone" id="phone" value="{{ old('phone', $participant->phone) }}" class="form-control @error('phone') is-invalid @enderror" maxlength="20">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="{{ route('participants.show', $participant) }}" class="btn-secondary-clean">Batal</a>
                        <button type="submit" class="btn-red">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
