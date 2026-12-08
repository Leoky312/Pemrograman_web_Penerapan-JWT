@include('layouts.header')

@if (session('flash_success'))
    <div class="alert alert-success alert-dismissible fade show border-0 mb-4" role="alert" style="background-color: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0 !important; border-radius: 6px;">
        <div>{!! session('flash_success') !!}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

@if (session('flash_error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 mb-4" role="alert" style="background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca !important; border-radius: 6px;">
        <div>{!! session('flash_error') !!}</div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h2 class="h4 fw-semibold mb-1" style="color: #0f172a;">Daftar Kamar Kost</h2>
        <p class="text-secondary small mb-0">Kelola master data kamar, penetapan tarif sewa per bulan, fasilitas, dan ketersediaan.</p>
    </div>
    <div>
        <a href="{{ url('/kamar/tambah') }}" class="btn btn-primary btn-sm px-3 shadow-none">
            Tambah Kamar Baru
        </a>
    </div>
</div>

<!-- Form Filter & Pencarian Kamar -->
<div class="card card-custom p-3 mb-4">
    <form method="GET" action="{{ url('/kamar') }}" class="row g-2 align-items-center">
        <div class="col-12 col-md-5">
            <input type="text" name="keyword" class="form-control" placeholder="Cari nomor kamar atau tipe..." value="{{ $keyword ?? '' }}">
        </div>
        <div class="col-12 col-md-4">
            <select name="status" class="form-select form-select-sm">
                <option value="">Semua Status Ketersediaan</option>
                <option value="tersedia" {{ (isset($status) && $status === 'tersedia') ? 'selected' : '' }}>Tersedia (Kosong)</option>
                <option value="terisi" {{ (isset($status) && $status === 'terisi') ? 'selected' : '' }}>Terisi (Ditempati)</option>
            </select>
        </div>
        <div class="col-12 col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary btn-sm px-3 flex-grow-1 shadow-none">
                Filter
            </button>
            @if (!empty($keyword) || !empty($status))
                <a href="{{ url('/kamar') }}" class="btn btn-light btn-sm border text-secondary px-3" title="Reset filter">
                    Reset
                </a>
            @endif
        </div>
    </form>
</div>

<div class="card card-custom p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover table-custom mb-0">
            <thead>
                <tr>
                    <th class="text-center" style="width: 60px;">No</th>
                    <th style="width: 84px;">Foto</th>
                    <th>Nomor Kamar</th>
                    <th>Tipe</th>
                    <th>Harga Sewa / Bln</th>
                    <th>Fasilitas</th>
                    <th class="text-center" style="width: 140px;">Status</th>
                    <th class="text-end" style="width: 160px;">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @if (empty($kamars))
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">
                            @if (!empty($keyword) || !empty($status))
                                <p class="mb-2">Tidak ditemukan data kamar yang sesuai dengan kriteria filter.</p>
                                <a href="{{ url('/kamar') }}" class="btn btn-sm btn-outline-secondary">
                                    Reset Filter Pencarian
                                </a>
                            @else
                                <p class="mb-2">Belum ada data kamar yang tersimpan.</p>
                                <a href="{{ url('/kamar/tambah') }}" class="btn btn-sm btn-outline-primary">
                                    Tambah Kamar Pertama
                                </a>
                            @endif
                        </td>
                    </tr>
                @else
                    @php $no = 1; @endphp
                    @foreach ($kamars as $kamar)
                        <tr>
                            <td class="text-center text-muted">{{ $no++ }}</td>
                            <td>
                                @if (!empty($kamar['foto_kamar']))
                                    <a href="{{ url('/files/' . $kamar['foto_kamar']) }}" target="_blank" title="Lihat foto Kamar {{ $kamar['nomor'] }}">
                                        <img src="{{ url('/files/' . $kamar['foto_kamar']) }}" alt="Foto Kamar {{ $kamar['nomor'] }}" style="width: 56px; height: 42px; object-fit: cover; border-radius: 4px; border: 1px solid #e2e8f0;">
                                    </a>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td>
                                <strong class="text-dark">Kamar {{ $kamar['nomor'] }}</strong>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border fw-normal" style="font-size: 0.8rem;">
                                    {{ $kamar['tipe'] }}
                                </span>
                            </td>
                            <td class="fw-medium text-dark">
                                Rp {{ number_format((float)$kamar['harga'], 0, ',', '.') }}
                            </td>
                            <td class="text-secondary small" style="max-width: 320px;">
                                @if (!empty($kamar['fasilitas']))
                                    {{ $kamar['fasilitas'] }}
                                @else
                                    <span class="text-muted fst-italic">Tidak ada catatan fasilitas</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($kamar['status'] === 'terisi')
                                    <span class="badge-terisi">Terisi</span>
                                @else
                                    <span class="badge-tersedia">Tersedia</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-1">
                                    @if ($kamar['status'] === 'tersedia')
                                        <a href="{{ url('/penghuni/tambah?kamar_id=' . $kamar['id']) }}" class="btn btn-outline-primary btn-sm" title="Check-in penghuni baru ke kamar ini">
                                            Check-in
                                        </a>
                                    @endif
                                    <a href="{{ url('/kamar/edit/' . $kamar['id']) }}" class="btn btn-light btn-sm border text-secondary" title="Edit kamar">
                                        Edit
                                    </a>
                                    @if ($kamar['status'] === 'terisi')
                                        <button type="button" class="btn btn-light btn-sm border text-muted" disabled title="Kamar terisi tidak dapat dihapus" style="cursor: not-allowed; opacity: 0.6;">
                                            Hapus
                                        </button>
                                    @else
                                        <form method="POST" action="{{ url('/kamar/hapus/' . $kamar['id']) }}" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data Kamar {{ addslashes($kamar['nomor']) }}?');">
                                            @csrf
                                            <input type="hidden" name="id" value="{{ $kamar['id'] }}">
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus kamar">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                @endif
            </tbody>
        </table>
    </div>
</div>

@include('layouts.footer')
