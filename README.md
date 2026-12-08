# Sistem Manajemen Kamar & Penghuni Kost (Kost Griya Mandiri)
### Proyek Lanjutan Pemrograman Web — Laravel 13, JWT Auth, File Upload & File Storage, REST API

Aplikasi web dan REST API manajemen kos berbasis **Laravel 13 (`PHP ^8.3`)** dengan arsitektur **MVC + Repository Pattern (PDO)**, autentikasi **JSON Web Token (JWT)** untuk Web & API, **File Upload & File Storage** untuk foto kamar dan foto KTP penghuni, serta endpoint **REST API JSON** terproteksi JWT.

---

## 1. Identitas Kelompok & Pembagian Tugas

- **Mata Kuliah:** Pemrograman Web
- **Institusi:** Universitas Muhammadiyah Malang (UMM)
- **Topik Proyek:** Sistem Informasi Operasional Kamar & Relasi Penghuni Kost (**JWT, File Upload, File Storage, REST API**)

| No | Nama Anggota | NIM | Peran Utama & Modul |
| :-: | :--- | :--- | :--- |
| **1** | **Anggota 1** | *202410370110190* | **JWT Authentication & User Management** (`JwtHelper`, `AuthMiddleware`, `AuthController`, Login/Register Web & API) |
| **2** | **Anggota 2** | *202410370110221* | **File Upload & File Storage** (`StorageService`, `FileController`, Upload Foto Kamar & Foto KTP Penghuni) |
| **3** | **Anggota 3** | *202410370110195* | **REST API JSON (JWT Protected), Dashboard Analytics, QA & Dokumentasi** (`ApiController`, `routes/api.php`, `database.sql`, `README.md`) |

---

## 2. Penjelasan Fitur Utama

1. **Autentikasi Pengguna (Login, Register & Logout):**
   - Pengguna dapat mendaftar akun baru (`/register`) dan masuk (`/login`) menggunakan email dan password yang di-hash dengan `bcrypt`.
   - Sesi web dilindungi menggunakan token JWT yang disimpan di session & cookie `HttpOnly`, sedangkan akses ke halaman internal (`/`, `/kamar`, `/penghuni`) otomatis diarahkan ke `/login` jika belum terautentikasi.
2. **Dashboard Statistik & Analitik:**
   - Menampilkan ringkasan metrik operasional kost secara *real-time*: total unit kamar, jumlah kamar tersedia, jumlah kamar terisi, persentase okupansi, estimasi omzet bulanan, serta daftar kamar kosong dan penghuni aktif terbaru.
3. **Manajemen Data Kamar (CRUD + Filter + Foto Kamar):**
   - Menampilkan daftar kamar beserta thumbnail foto kamar, pencarian berdasarkan nomor/tipe kamar (`?keyword=`), dan filter status (`tersedia` / `terisi`).
   - Tambah dan edit kamar mendukung upload **foto kamar**, serta validasi nomor kamar unik dan proteksi agar kamar berstatus `terisi` tidak dapat dihapus.
4. **Manajemen Penghuni (Check-in, Checkout + Foto KTP):**
   - Form check-in hanya menampilkan kamar yang masih `tersedia`, memvalidasi NIK (minimal 16 digit angka) dan nomor HP, serta mendukung upload **foto KTP**.
   - Proses check-in dan checkout berjalan secara transaksional (*atomic*): check-in mengubah status kamar menjadi `terisi`, dan checkout mengubah status kamar kembali menjadi `tersedia`.
5. **REST API JSON Terproteksi JWT:**
   - Menyediakan endpoint JSON untuk autentikasi (`/api/auth/login`, `/api/auth/register`, `/api/auth/me`) serta operasional kost (`/api/dashboard`, `/api/kamar`, `/api/penghuni`, `/api/penghuni/checkout/{id}`) lengkap dengan dukungan upload file via `multipart/form-data`.

---

## 3. Penerapan Topik Minggu 12

### A. JSON Web Token (JWT Authentication)
- **Implementasi Token (`app/Core/JwtHelper.php`):**
  - Token dibuat menggunakan algoritma **HS256** (`hash_hmac('sha256', ...)`), terdiri dari `header`, `payload` (`sub`, `name`, `email`, `role`, `iat`, `exp`), dan `signature` yang di-encode dengan Base64URL.
  - Verifikasi token menggunakan `hash_equals()` untuk mencegah *timing attack* dan memeriksa klaim `exp` agar token kedaluwarsa otomatis ditolak.
- **Proteksi Middleware (`app/Http/Middleware/AuthMiddleware.php`):**
  - **Mode Web (`jwt.auth:web`):** Memvalidasi JWT dari session/cookie `HttpOnly` dan menyuntikkan data user ke controller & Blade view. Jika tidak valid, pengguna diarahkan ke `/login`.
  - **Mode API (`jwt.auth:api`):** Membaca header `Authorization: Bearer <token>`. Jika token kosong, rusak, atau kedaluwarsa, server mengembalikan HTTP `401 Unauthorized` dalam format JSON.

### B. File Upload
- **Form & API Upload:**
  - Form tambah/edit kamar (`resources/views/kamar/create.blade.php`, `edit.blade.php`) dan form check-in penghuni (`resources/views/penghuni/create.blade.php`) menggunakan `enctype="multipart/form-data"`.
  - Endpoint `POST /api/kamar` dan `POST /api/penghuni` di `ApiController` juga menerima file upload `foto_kamar` dan `foto_ktp`.
- **Validasi File (`app/Core/StorageService.php`):**
  - Ukuran file dibatasi maksimal **2 MB** (`2097152` byte).
  - Tipe file diverifikasi berdasarkan **MIME type asli** menggunakan `finfo_file()` (hanya mengizinkan `image/jpeg`, `image/png`, `image/webp`), bukan sekadar ekstensi nama file.

### C. File Storage
- **Penyimpanan Terstruktur:**
  - File yang lolos validasi diberi nama acak aman (`bin2hex(random_bytes(8)).{ext}`) agar tidak saling menimpa, lalu disimpan ke `storage/uploads/kamar/` dan `storage/uploads/ktp/`.
  - Path relatif (misalnya `kamar/a1b2c3d4.jpg`) dicatat di kolom `foto_kamar` (tabel `kamar`) dan `foto_ktp` (tabel `penghuni`).
  - Saat foto kamar diperbarui atau data kamar dihapus, `StorageService::delete()` otomatis menghapus file lama dari disk agar tidak menumpuk sampah file.
- **Penyajian File Aman (`app/Http/Controllers/FileController.php`):**
  - File di `storage/uploads/` tidak dibuka langsung sebagai file statis publik, melainkan disajikan melalui rute `GET /files/{folder}/{filename}` dengan validasi folder (`kamar` / `ktp`), `basename()` untuk mencegah *directory traversal*, dan header `Content-Type` sesuai MIME aslinya.

### D. REST API JSON
- Seluruh endpoint API berada di `routes/api.php` dan ditangani oleh `AuthController` (modul auth) serta `ApiController` (modul dashboard, kamar, penghuni).
- Setiap respon menggunakan format JSON terstandar (`success`, `message`, `data` / `errors`) dengan status HTTP yang sesuai (`200`, `201`, `401`, `404`, `422`).

---

## 4. Dokumentasi Tampilan (Screenshot)

> Pastikan file gambar berikut sudah disimpan di folder `docs/screenshots/` sebelum di-push ke GitHub agar tampil otomatis pada README:

### 1. Halaman Login & Register (JWT Web Auth)
![Halaman Login](docs/screenshots/01-login.png)

### 2. Dashboard Statistik Kost
![Dashboard Statistik](docs/screenshots/02-dashboard.png)

### 3. Daftar Kamar & Upload Foto Kamar
![Daftar Kamar](docs/screenshots/03-kamar.png)

### 4. Daftar Penghuni & Upload Foto KTP
![Daftar Penghuni](docs/screenshots/04-penghuni.png)

### 5. Pengujian REST API JWT (Login & Bearer Token)
![Uji API JWT](docs/screenshots/05-api-jwt.jpg)

---

## 5. Daftar Endpoint Web & REST API

### A. Endpoint Web (`routes/web.php`)
| HTTP Method | URI Endpoint | Controller & Action | Deskripsi |
| :---: | :--- | :--- | :--- |
| **GET / POST** | `/login`, `/register`, `/logout` | `AuthController` | Halaman & proses autentikasi Web (JWT Cookie/Session) |
| **GET** | `/`, `/dashboard` | `DashboardController@index` | Dashboard ringkasan metrik statistik operasional kost |
| **GET** | `/kamar` | `KamarController@index` | Daftar kamar dengan pencarian `?keyword=` & filter `?status=` |
| **GET / POST** | `/kamar/tambah`, `/kamar/simpan` | `KamarController@create`, `store` | Tambah kamar baru + upload `foto_kamar` |
| **GET / POST** | `/kamar/edit/{id}`, `/kamar/update/{id}` | `KamarController@edit`, `update` | Edit data kamar + ganti `foto_kamar` (hapus foto lama) |
| **POST / GET** | `/kamar/hapus/{id}` | `KamarController@delete` | Hapus kamar (dilindungi status `terisi`, hapus foto terkait) |
| **GET** | `/penghuni` | `PenghuniController@index` | Daftar penghuni aktif beserta preview `foto_ktp` |
| **GET / POST** | `/penghuni/tambah`, `/penghuni/simpan` | `PenghuniController@create`, `store` | Check-in penghuni baru + upload `foto_ktp` |
| **POST** | `/penghuni/checkout/{id}` | `PenghuniController@checkout` | Proses checkout & kembalikan status kamar menjadi `tersedia` |
| **GET** | `/files/{folder}/{filename}` | `FileController@show` | Menyajikan gambar dari `storage/uploads/{folder}/{filename}` |

### B. Endpoint REST API JSON (`routes/api.php`)
| HTTP Method | URI Endpoint | Auth JWT | Deskripsi |
| :---: | :--- | :---: | :--- |
| **POST** | `/api/auth/register` | Publik | Registrasi user baru & mengembalikan JWT `token` |
| **POST** | `/api/auth/login` | Publik | Login user & mengembalikan JWT `token` |
| **GET** | `/api/auth/me` | Bearer JWT | Mengembalikan profil user yang sedang login |
| **GET** | `/api/dashboard` | Bearer JWT | Statistik total kamar, okupansi, estimasi omzet & penghuni aktif |
| **GET** | `/api/kamar` | Bearer JWT | List kamar + filter `?status=` & `?keyword=` (beserta `foto_kamar_url`) |
| **POST** | `/api/kamar` | Bearer JWT | Tambah kamar via API (mendukung upload `foto_kamar`) |
| **GET** | `/api/penghuni` | Bearer JWT | List penghuni aktif + info kamar (beserta `foto_ktp_url`) |
| **POST** | `/api/penghuni` | Bearer JWT | Check-in penghuni via API (mendukung upload `foto_ktp`) |
| **POST** | `/api/penghuni/checkout/{id}` | Bearer JWT | Checkout penghuni & ubah status kamar menjadi `tersedia` |

---

## 6. Struktur Direktori Proyek

```text
Pemrograman_web_Penerapan-JWT-main/
├─ app/
│  ├─ Core/
│  │  ├─ JwtHelper.php                 # Sign & verify JWT HS256
│  │  └─ StorageService.php            # Validasi MIME, ukuran maks 2MB, simpan & hapus file
│  ├─ Http/
│  │  ├─ Middleware/
│  │  │  └─ AuthMiddleware.php         # Guard JWT untuk Web & API
│  │  └─ Controllers/
│  │     ├─ ApiController.php          # REST API JSON terproteksi JWT
│  │     ├─ AuthController.php         # Login, Register, Logout Web & API
│  │     ├─ DashboardController.php    # Dashboard statistik kost
│  │     ├─ FileController.php         # Penyajian aman file upload
│  │     ├─ KamarController.php        # CRUD Kamar + upload/hapus foto_kamar
│  │     └─ PenghuniController.php     # Check-in/Checkout penghuni + upload foto_ktp
│  ├─ Models/                          # Model User, Kamar, Penghuni
│  └─ Repositories/                    # UserRepository, KamarRepository, PenghuniRepository (PDO)
├─ config/jwt.php                      # Konfigurasi secret key, TTL, dan cookie JWT
├─ database/
│  ├─ migrations/                      # Skema tabel users, kamar (+foto_kamar), penghuni (+foto_ktp)
│  └─ seeders/DatabaseSeeder.php       # Seeder akun admin & dummy data kamar/penghuni
├─ docs/screenshots/                   # Dokumentasi screenshot aplikasi & API
├─ resources/views/                    # Blade templates (auth, dashboard, kamar, penghuni, errors)
├─ routes/
│  ├─ api.php                          # Rute REST API
│  └─ web.php                          # Rute halaman Web & /files/{folder}/{filename}
├─ storage/uploads/
│  ├─ kamar/                           # Penyimpanan file foto kamar
│  └─ ktp/                             # Penyimpanan file foto KTP penghuni
├─ database.sql                        # SQL dump siap import (db_kostan)
└─ composer.json                       # Konfigurasi Laravel 13 & PSR-4 ("App\\": "app/")
```

---

## 7. Cara Menjalankan Aplikasi di Komputer Lokal

### Langkah 1: Instalasi Dependensi & Konfigurasi `.env`
```bash
composer install
cp .env.example .env
php artisan key:generate
```
Atur koneksi MySQL Laragon/XAMPP di `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_kostan
DB_USERNAME=root
DB_PASSWORD=
```

### Langkah 2: Persiapan Database
- **Opsi A (Laravel Migration + Seeder — Rekomendasi):**
  ```bash
  php artisan migrate:fresh --seed
  ```
- **Opsi B (Import SQL Manual):**
  Impor berkas `database.sql` ke MySQL/phpMyAdmin untuk membuat database `db_kostan`, tabel, dan data dummy.

**Akun Admin Default (Login Web & API):**
- **Email:** `admin@kostgriya.test`
- **Password:** `admin123`

### Langkah 3: Menjalankan Server & Uji API
```bash
php artisan serve
```
Akses web di `http://127.0.0.1:8000`.

Contoh pengujian API dengan `curl`:
```bash
# 1. Login untuk mendapatkan JWT Token
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@kostgriya.test","password":"admin123"}'

# 2. Akses daftar kamar dengan Bearer Token
curl -X GET "http://127.0.0.1:8000/api/kamar?status=tersedia" \
  -H "Authorization: Bearer <TOKEN_JWT>"
```
