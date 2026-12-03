@extends('layouts.app')

@section('title', 'Daftar Peserta - KursusKu')

@section('content')
<section class="courses-hero-compact">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8 col-12">
                <span class="badge-kursusku-red mb-2 d-inline-block">Manajemen Operasional</span>
                <h1 class="courses-hero-compact-title">
                    Daftar <span>Peserta</span>
                </h1>
                <p class="courses-hero-compact-desc">
                    Kelola data peserta (Participant), foto identitas, kontak, dan riwayat kursus yang diikuti di KursusKu.
                </p>
            </div>
        </div>
    </div>
</section>

<section class="courses-content-wrapper">
    <div class="container">
        @if (session('success'))
            <div class="alert-kursusku-success mb-4 shadow-sm" role="alert">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" class="text-success flex-shrink-0">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <div class="flex-grow-1">
                    <strong>Berhasil!</strong> {{ session('success') }}
                </div>
                <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="courses-table-card">
            <div class="courses-table-header">
                <div>
                    <h2 class="courses-header-title">Daftar Peserta</h2>
                    <p class="courses-header-subtitle">Seluruh data peserta yang terdaftar melalui admin, operator, maupun pendaftaran publik.</p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="badge bg-light text-dark border px-3 py-2 fw-medium rounded-pill">
                        {{ $participants->total() }} Peserta Terdaftar
                    </span>
                    <a href="{{ route('participants.create') }}" class="btn-red">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                        </svg>
                        Tambah Peserta
                    </a>
                </div>
            </div>

            <!-- Search & Course Filter -->
            <div class="p-3 px-4 border-bottom bg-light">
                <form method="GET" action="{{ route('participants.index') }}" class="row g-2 align-items-center">
                    <div class="col-md-5 col-12">
                        <label for="q" class="visually-hidden">Cari peserta</label>
                        <input
                            type="text"
                            name="q"
                            id="q"
                            value="{{ $q }}"
                            class="form-control"
                            placeholder="Cari nama, email, atau nomor HP..."
                        >
                    </div>
                    <div class="col-md-4 col-sm-6 col-12">
                        <label for="course_id" class="visually-hidden">Filter kursus</label>
                        <select name="course_id" id="course_id" class="form-select">
                            <option value="">Semua Kursus</option>
                            @foreach ($courses as $courseItem)
                                <option value="{{ $courseItem->id }}" @selected((string) $courseId === (string) $courseItem->id)>
                                    {{ $courseItem->code }} &mdash; {{ $courseItem->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 col-sm-6 col-12 d-flex gap-2">
                        <button type="submit" class="btn-red flex-grow-1 flex-md-grow-0 justify-content-center">Cari</button>
                        <a href="{{ route('participants.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center">Reset</a>
                    </div>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table-courses-clean">
                    <thead>
                        <tr>
                            <th class="text-center" style="width: 50px;">No.</th>
                            <th style="width: 60px;">Foto</th>
                            <th>Nama &amp; Email</th>
                            <th>Nomor HP</th>
                            <th class="text-center" style="width: 130px;">Kursus Diikuti</th>
                            <th class="text-center" style="width: 180px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($participants as $participant)
                            <tr>
                                <td class="text-center fw-semibold text-muted">{{ ($participants->firstItem() ?? 0) + $loop->index }}</td>
                                <td>
                                    @if ($participant->photo)
                                        <img
                                            src="{{ route('participants.photo', $participant) }}"
                                            alt="Foto {{ $participant->name }}"
                                            class="rounded-circle object-fit-cover border"
                                            style="width: 40px; height: 40px;"
                                        >
                                    @else
                                        <div class="dashboard-avatar-fallback" style="width: 40px; height: 40px; font-size: 0.85rem;">
                                            {{ $participant->initials }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    <div class="course-name-text">{{ $participant->name }}</div>
                                    <div class="text-muted small">{{ $participant->email }}</div>
                                </td>
                                <td class="text-nowrap">
                                    {{ $participant->phone ?: '-' }}
                                </td>
                                <td class="text-center text-nowrap">
                                    <span class="quota-tag">{{ $participant->enrollments_count }} kursus</span>
                                </td>
                                <td class="text-center text-nowrap">
                                    <div class="action-buttons-group">
                                        <a href="{{ route('participants.show', $participant) }}" class="btn btn-sm btn-outline-secondary" title="Lihat Detail">
                                            Detail
                                        </a>
                                        <a href="{{ route('participants.edit', $participant) }}" class="btn btn-sm btn-outline-warning text-dark" title="Edit Peserta">
                                            Edit
                                        </a>
                                        @if (auth()->user()?->isAdmin())
                                            <form action="{{ route('participants.destroy', $participant) }}" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus peserta {{ $participant->name }}? Semua data enrollment terkait juga akan terhapus.');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Peserta">
                                                    Hapus
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <div class="py-3">
                                        <p class="mb-2 fw-semibold text-dark">Peserta Tidak Ditemukan</p>
                                        <p class="mb-3 small">Belum ada data peserta atau tidak ada yang cocok dengan pencarian Anda.</p>
                                        @if ($q !== '' || !empty($courseId))
                                            <a href="{{ route('participants.index') }}" class="btn btn-sm btn-outline-secondary">Hapus Pencarian &amp; Filter</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($participants->hasPages())
                <div class="p-3 px-4 border-top d-flex flex-wrap justify-content-between align-items-center gap-2 bg-light">
                    <div class="text-muted small">
                        Menampilkan {{ $participants->firstItem() }}&ndash;{{ $participants->lastItem() }} dari {{ $participants->total() }} peserta
                    </div>
                    {{ $participants->links() }}
                </div>
            @endif
        </div>
    </div>
</section>
@endsection
