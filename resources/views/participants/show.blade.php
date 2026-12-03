@extends('layouts.app')

@section('title', 'Detail Peserta: ' . $participant->name . ' - KursusKu')

@section('content')
<section class="courses-hero-compact">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 col-12">
                <span class="badge-kursusku-red mb-2 d-inline-block">Detail Peserta</span>
                <h1 class="courses-hero-compact-title">
                    <span>{{ $participant->name }}</span>
                </h1>
                <p class="courses-hero-compact-desc">
                    Informasi identitas peserta dan daftar kursus yang telah didaftarkan.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="courses-content-wrapper">
    <div class="container">
        @if (session('success'))
            <div class="alert-kursusku-success mb-4 shadow-sm" role="alert">
                <div class="flex-grow-1"><strong>Berhasil!</strong> {{ session('success') }}</div>
            </div>
        @endif

        <div class="create-course-container">
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    @if ($participant->photo)
                        <img src="{{ route('participants.photo', $participant) }}" alt="Foto {{ $participant->name }}" class="rounded-circle object-fit-cover border" style="width: 64px; height: 64px;">
                    @else
                        <div class="dashboard-avatar-fallback" style="width: 64px; height: 64px; font-size: 1.25rem;">{{ $participant->initials }}</div>
                    @endif
                    <div>
                        <h2 class="h4 fw-bold text-dark mb-0">{{ $participant->name }}</h2>
                        <div class="text-muted small">{{ $participant->email }}</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('participants.index') }}" class="btn-secondary-clean py-2 px-3">Kembali</a>
                    <a href="{{ route('participants.edit', $participant) }}" class="btn btn-warning text-dark fw-semibold py-2 px-3">Edit</a>
                    @if (auth()->user()?->isAdmin())
                        <form action="{{ route('participants.destroy', $participant) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus peserta {{ $participant->name }} beserta seluruh enrollment-nya?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger py-2 px-3">Hapus</button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="create-form-card mb-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="text-muted small mb-1">Email</div>
                            <div class="fw-semibold text-dark">{{ $participant->email }}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="text-muted small mb-1">Nomor HP</div>
                            <div class="fw-semibold text-dark">{{ $participant->phone ?: '-' }}</div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="p-3 bg-light rounded-3 border h-100">
                            <div class="text-muted small mb-1">Total Kursus Diikuti</div>
                            <div class="fw-bold fs-5 text-dark">{{ $participant->enrollments->count() }} Kursus</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="courses-table-card">
                <div class="courses-table-header">
                    <div>
                        <h3 class="courses-header-title">Daftar Kursus yang Diikuti</h3>
                        <p class="courses-header-subtitle">Riwayat enrollment peserta pada sistem KursusKu.</p>
                    </div>
                    <a href="{{ route('enrollments.create') }}" class="btn-red btn-sm">+ Tambah Enrollment</a>
                </div>
                <div class="table-responsive">
                    <table class="table-courses-clean">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama Kursus</th>
                                <th>Tanggal Mulai</th>
                                <th>Status Enrollment</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($participant->enrollments as $enrollment)
                                <tr>
                                    <td><span class="course-code-pill">{{ $enrollment->course->code }}</span></td>
                                    <td class="fw-semibold text-dark">{{ $enrollment->course->name }}</td>
                                    <td class="text-nowrap">{{ $enrollment->course->start_date?->format('d M Y') ?? '-' }}</td>
                                    <td>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle text-uppercase px-2 py-1">
                                            {{ $enrollment->status }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">Peserta ini belum terdaftar pada kursus mana pun.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
