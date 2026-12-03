@extends('layouts.app')

@section('title', 'Pendaftaran Kursus Publik - KursusKu')

@section('content')
<section class="enrollment-hero-compact">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 col-12">
                <span class="badge-kursusku-red mb-2 d-inline-block">Pendaftaran Mandiri</span>
                <h1 class="enrollment-hero-title">
                    Daftar Kursus di KursusKu
                </h1>
                <p class="enrollment-hero-desc">
                    Pilih kursus yang sedang dibuka, lengkapi data diri Anda, dan amankan kursi belajar Anda secara langsung.
                </p>
            </div>
        </div>
    </div>
</section>

<div class="enrollment-content-wrapper">
    <div class="container">
        @if (session('success'))
            <div class="alert alert-kursusku-success alert-dismissible fade show mb-4" role="alert">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
                <div class="flex-grow-1">
                    <strong class="d-block mb-1">Pendaftaran Berhasil!</strong>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-kursusku-danger alert-dismissible fade show mb-4" role="alert">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <strong>Terdapat kesalahan pada formulir:</strong>
                </div>
                <ul class="mb-0 ps-4">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="enrollment-card-wrapper">
            <div class="row g-0">
                <div class="col-lg-5 col-12">
                    <div class="enrollment-info-sidebar">
                        <div>
                            <span class="badge-kursusku-red mb-3 d-inline-block">Alur Pendaftaran</span>
                            <h2 class="enrollment-info-title">
                                Mulai Belajar <span>Hari Ini</span>
                            </h2>
                            <p class="enrollment-info-desc">
                                Pendaftaran terbuka untuk umum tanpa perlu membuat akun terlebih dahulu. Pastikan email yang digunakan aktif dan valid.
                            </p>

                            <ul class="enrollment-benefit-list">
                                <li class="enrollment-benefit-item">
                                    <svg class="enrollment-benefit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <div>
                                        <strong>Kuota Real-Time</strong>
                                        <div class="small mt-1" style="color: #A3A3A3 !important;">Hanya kursus berstatus buka dan memiliki sisa kursi yang dapat dipilih.</div>
                                    </div>
                                </li>
                                <li class="enrollment-benefit-item">
                                    <svg class="enrollment-benefit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <div>
                                        <strong>Satu Email untuk Banyak Kursus</strong>
                                        <div class="small mt-1" style="color: #A3A3A3 !important;">Peserta yang sudah pernah mendaftar dapat menggunakan email yang sama untuk kursus lain.</div>
                                    </div>
                                </li>
                                <li class="enrollment-benefit-item">
                                    <svg class="enrollment-benefit-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="20 6 9 17 4 12"></polyline>
                                    </svg>
                                    <div>
                                        <strong>Perlindungan Privasi</strong>
                                        <div class="small mt-1" style="color: #A3A3A3 !important;">Foto peserta disimpan pada penyimpanan privat yang hanya dapat diakses staf pengelola.</div>
                                    </div>
                                </li>
                            </ul>
                        </div>

                        <div class="enrollment-info-badge">
                            <div class="fw-bold mb-1" style="color: #FFA3A8;">Format Foto Didukung</div>
                            JPG, JPEG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
                        </div>
                    </div>
                </div>

                <div class="col-lg-7 col-12">
                    <div class="enrollment-form-panel">
                        <h2 class="enrollment-form-title">Formulir Pendaftaran Peserta</h2>
                        <p class="enrollment-form-subtitle">Lengkapi data diri Anda untuk mendaftar ke kursus pilihan.</p>

                        <form method="POST" action="{{ route('registration.store') }}" enctype="multipart/form-data" novalidate>
                            @csrf

                            <div class="mb-4">
                                <label for="course_id" class="form-label fw-semibold">
                                    Pilih Kursus <span class="text-danger">*</span>
                                </label>
                                <select name="course_id"
                                        id="course_id"
                                        data-availability-template="{{ url('/courses/__COURSE__/availability') }}"
                                        class="form-select @error('course_id') is-invalid @enderror"
                                        required>
                                    <option value="">-- Pilih Kursus yang Tersedia --</option>
                                    @foreach ($courses as $course)
                                        <option value="{{ $course->id }}" @selected((string) old('course_id', $selectedCourseId) === (string) $course->id)>
                                            {{ $course->code }} &mdash; {{ $course->name }} (Sisa {{ $course->remainingQuota() }}/{{ $course->quota }} kursi)
                                        </option>
                                    @endforeach
                                </select>
                                @error('course_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror

                                <div id="availability" class="alert alert-secondary mt-2 mb-0 py-2 small" role="status">
                                    Pilih kursus untuk melihat informasi sisa kursi secara real-time.
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="name" class="form-label fw-semibold">
                                    Nama Lengkap <span class="text-danger">*</span>
                                </label>
                                <input type="text"
                                       name="name"
                                       id="name"
                                       value="{{ old('name') }}"
                                       class="form-control @error('name') is-invalid @enderror"
                                       maxlength="100"
                                       placeholder="Masukkan nama lengkap Anda"
                                       required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label for="email" class="form-label fw-semibold">
                                        Alamat Email <span class="text-danger">*</span>
                                    </label>
                                    <input type="email"
                                           name="email"
                                           id="email"
                                           value="{{ old('email') }}"
                                           class="form-control @error('email') is-invalid @enderror"
                                           maxlength="120"
                                           placeholder="nama@email.com"
                                           required>
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label for="phone" class="form-label fw-semibold">
                                        Nomor HP
                                    </label>
                                    <input type="text"
                                           name="phone"
                                           id="phone"
                                           value="{{ old('phone') }}"
                                           class="form-control @error('phone') is-invalid @enderror"
                                           maxlength="20"
                                           placeholder="081234567890">
                                    @error('phone')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="mb-4">
                                <label for="photo" class="form-label fw-semibold">Foto Peserta (Opsional)</label>
                                <div class="d-flex align-items-center gap-3 p-3 bg-light rounded-3 border">
                                    <img src="" alt="Preview Foto" class="rounded-circle object-fit-cover border js-avatar-preview d-none flex-shrink-0" style="width: 56px; height: 56px;">
                                    <div class="dashboard-avatar-fallback js-avatar-fallback flex-shrink-0" style="width: 56px; height: 56px; font-size: 1.1rem;">P</div>
                                    <div class="flex-grow-1">
                                        <input type="file"
                                               name="photo"
                                               id="photo"
                                               accept=".jpg,.jpeg,.png,.webp"
                                               class="form-control form-control-sm js-avatar-input @error('photo') is-invalid @enderror">
                                        <div class="form-text small mb-0">Format JPG, JPEG, PNG, atau WEBP. Maksimal 2 MB.</div>
                                        @error('photo')
                                            <div class="invalid-feedback d-block">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn-red w-100 py-3 fs-6 shadow-sm justify-content-center">
                                Daftar Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
