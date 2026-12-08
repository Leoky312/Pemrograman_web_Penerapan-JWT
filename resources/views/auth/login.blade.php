@include('layouts.header')

<div class="row justify-content-center py-4">
    <div class="col-12 col-sm-10 col-md-7 col-lg-5">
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

        <div class="card card-custom p-4">
            <div class="border-bottom pb-3 mb-4">
                <h2 class="h5 fw-semibold mb-1" style="color: #0f172a;">Masuk ke Sistem</h2>
                <p class="text-muted small mb-0">Gunakan akun terdaftar untuk mengelola data kamar dan penghuni kost.</p>
            </div>

            <form method="POST" action="{{ url('/login') }}">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label small fw-medium text-dark">Alamat Email <span class="text-danger">*</span></label>
                    <input type="email" class="form-control" id="email" name="email" value="{{ $old['email'] ?? '' }}" placeholder="admin@kostgriya.test" required autofocus>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label small fw-medium text-dark">Password <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                </div>

                <div class="d-grid mb-3">
                    <button type="submit" class="btn btn-primary py-2">Masuk</button>
                </div>

                <div class="text-center small text-secondary pt-2 border-top">
                    Belum memiliki akun?
                    <a href="{{ url('/register') }}" class="text-decoration-none fw-medium">Daftar sekarang</a>
                </div>
            </form>
        </div>
    </div>
</div>

@include('layouts.footer')
