@include('layouts.header')

<div class="row justify-content-center py-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
        @if (session('flash_error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 mb-4" role="alert" style="background-color: #fef2f2; color: #991b1b; border: 1px solid #fecaca !important; border-radius: 6px;">
                <div>{!! session('flash_error') !!}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        @endif

        <div class="card card-custom p-4">
            <div class="border-bottom pb-3 mb-4">
                <h2 class="h5 fw-semibold mb-1" style="color: #0f172a;">Daftar Akun Baru</h2>
                <p class="text-muted small mb-0">Buat akun baru untuk mengakses Sistem Manajemen Kost Griya Mandiri.</p>
            </div>

            <form method="POST" action="{{ url('/register') }}">
                @csrf

                <div class="mb-3">
                    <label for="name" class="form-label small fw-medium text-dark">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="name" name="name" value="{{ $old['name'] ?? '' }}" placeholder="Misal: Budi Santoso" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label small fw-medium text-dark">Alamat Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ $old['email'] ?? '' }}" placeholder="nama@email.com" required>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label small fw-medium text-dark">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Minimal 6 karakter" minlength="6" required>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label small fw-medium text-dark">Konfirmasi Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password" minlength="6" required>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary py-2">Daftar Akun</button>
                </div>

                <div class="text-center small text-secondary pt-2 border-top">
                    Sudah punya akun?
                    <a href="{{ url('/login') }}" class="text-decoration-none fw-medium">Masuk di sini</a>
                </div>
            </form>
        </div>
    </div>
</div>

@include('layouts.footer')
