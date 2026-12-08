@include('layouts.header')

<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="{{ url('/kamar') }}" class="text-decoration-none text-secondary">Daftar Kamar</a></li>
        <li class="breadcrumb-item active" aria-current="page">Edit Kamar {{ $kamar['nomor'] }}</li>
    </ol>
</nav>

<div class="row justify-content-center">
    <div class="col-lg-7">
        @if (session('flash_error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 mb-4" role="alert" style="background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca !important; border-radius: 6px;">
                <div>{!! session('flash_error') !!}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <div class="card card-custom p-4">
            <div class="border-bottom pb-3 mb-4">
                <h2 class="h5 fw-semibold mb-1" style="color: #0f172a;">Edit Data Kamar {{ $kamar['nomor'] }}</h2>
                <p class="text-muted small mb-0">Perbarui spesifikasi fasilitas, tarif sewa, tipe, atau status kamar.</p>
            </div>

            <form method="POST" action="{{ url('/kamar/update/' . $kamar['id']) }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="id" value="{{ $kamar['id'] }}">

                <div class="mb-3">
                    <label for="nomor" class="form-label small fw-medium text-dark">Nomor Kamar <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="nomor" name="nomor" value="{{ $kamar['nomor'] }}" required>
                    <div class="form-text small text-muted">Pastikan nomor kamar tidak menduplikasi nomor kamar yang telah ada.</div>
                </div>

                <div class="mb-3">
                    <label for="tipe" class="form-label small fw-medium text-dark">Tipe Kamar <span class="text-danger">*</span></label>
                    <select class="form-select" id="tipe" name="tipe" required>
                        <option value="Standard" {{ ($kamar['tipe'] === 'Standard') ? 'selected' : '' }}>Standard</option>
                        <option value="Deluxe" {{ ($kamar['tipe'] === 'Deluxe') ? 'selected' : '' }}>Deluxe</option>
                        <option value="VIP" {{ ($kamar['tipe'] === 'VIP') ? 'selected' : '' }}>VIP</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="harga" class="form-label small fw-medium text-dark">Harga Sewa per Bulan (Rp) <span class="text-danger">*</span></label>
                    <input type="number" class="form-control" id="harga" name="harga" value="{{ (int)$kamar['harga'] }}" min="1" step="1000" required>
                </div>

                <div class="mb-3">
                    <label for="status" class="form-label small fw-medium text-dark">Status Kamar <span class="text-danger">*</span></label>
                    <select class="form-select" id="status" name="status" required>
                        <option value="tersedia" {{ ($kamar['status'] === 'tersedia') ? 'selected' : '' }}>Tersedia (Kosong)</option>
                        <option value="terisi" {{ ($kamar['status'] === 'terisi') ? 'selected' : '' }}>Terisi (Ditempati)</option>
                    </select>
                    <div class="form-text small text-muted">Status kamar akan otomatis berganti ke 'terisi' saat proses check-in penghuni.</div>
                </div>

                <div class="mb-4">
                    <label for="fasilitas" class="form-label small fw-medium text-dark">Fasilitas Kamar</label>
                    <textarea class="form-control" id="fasilitas" name="fasilitas" rows="3">{{ $kamar['fasilitas'] ?? '' }}</textarea>
                </div>

                <div class="mb-4">
                    <label for="foto_kamar" class="form-label small fw-medium text-dark">Foto Kamar</label>
                    @if (!empty($kamar['foto_kamar']))
                        <div class="mb-2 d-flex align-items-center gap-3">
                            <a href="{{ url('/files/' . $kamar['foto_kamar']) }}" target="_blank" title="Lihat foto kamar saat ini">
                                <img src="{{ url('/files/' . $kamar['foto_kamar']) }}" alt="Foto Kamar {{ $kamar['nomor'] }}" style="width: 96px; height: 72px; object-fit: cover; border-radius: 6px; border: 1px solid #cbd5e1;">
                            </a>
                            <span class="small text-muted">Foto saat ini. Upload file baru di bawah jika ingin mengganti.</span>
                        </div>
                    @endif
                    <input type="file" class="form-control" id="foto_kamar" name="foto_kamar" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text small text-muted">Opsional. Format JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.</div>
                </div>

                <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                    <a href="{{ url('/kamar') }}" class="btn btn-outline-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary px-4">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@include('layouts.footer')
