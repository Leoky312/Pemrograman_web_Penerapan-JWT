<?php

namespace App\Http\Controllers;

use App\Core\StorageService;
use App\Repositories\KamarRepository;
use App\Repositories\PenghuniRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDO;
use Throwable;

/**
 * ApiController - Menyediakan endpoint REST API JSON terproteksi JWT
 * untuk modul Dashboard, Kamar, dan Penghuni (beserta File Upload & Storage).
 */
class ApiController extends Controller
{
    private PDO $db;
    private KamarRepository $kamarRepo;
    private PenghuniRepository $penghuniRepo;
    private StorageService $storage;

    public function __construct(
        ?PDO $pdo = null,
        ?KamarRepository $kamarRepo = null,
        ?PenghuniRepository $penghuniRepo = null,
        ?StorageService $storage = null
    ) {
        $this->db = $pdo ?? DB::connection()->getPdo();
        $this->kamarRepo = $kamarRepo ?? new KamarRepository($this->db);
        $this->penghuniRepo = $penghuniRepo ?? new PenghuniRepository($this->db);
        $this->storage = $storage ?? new StorageService();
    }

    /**
     * GET /api/dashboard
     * Mengembalikan ringkasan statistik kamar, okupansi, dan estimasi omzet.
     */
    public function dashboard(): JsonResponse
    {
        $totalKamar = (int)$this->db->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
        $kamarTerisi = (int)$this->db->query("SELECT COUNT(*) FROM kamar WHERE status = 'terisi'")->fetchColumn();
        $kamarTersedia = (int)$this->db->query("SELECT COUNT(*) FROM kamar WHERE status = 'tersedia'")->fetchColumn();
        $estimasiOmzet = (float)$this->db->query("SELECT COALESCE(SUM(harga), 0) FROM kamar WHERE status = 'terisi'")->fetchColumn();
        $totalPenghuniAktif = (int)$this->db->query("SELECT COUNT(*) FROM penghuni WHERE status_sewa = 'aktif'")->fetchColumn();

        $persentaseOkupansi = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100, 2) : 0.0;

        return response()->json([
            'success' => true,
            'data' => [
                'total_kamar' => $totalKamar,
                'kamar_terisi' => $kamarTerisi,
                'kamar_tersedia' => $kamarTersedia,
                'persentase_okupansi' => $persentaseOkupansi,
                'estimasi_omzet_bulanan' => $estimasiOmzet,
                'total_penghuni_aktif' => $totalPenghuniAktif,
            ],
        ], 200);
    }

    /**
     * GET /api/kamar
     * Mengembalikan daftar kamar (mendukung filter ?status= dan ?keyword= atau ?q=).
     */
    public function listKamar(Request $request): JsonResponse
    {
        $keyword = trim((string)($request->query('keyword') ?? $request->query('q') ?? ''));
        $status = trim((string)$request->query('status', ''));

        $kamars = ($keyword !== '' || $status !== '')
            ? $this->kamarRepo->search($keyword, $status)
            : $this->kamarRepo->all();

        $data = array_map(fn(array $kamar) => $this->formatKamar($kamar), $kamars);

        return response()->json([
            'success' => true,
            'count' => count($data),
            'data' => $data,
        ], 200);
    }

    /**
     * POST /api/kamar
     * Menambahkan kamar baru via API (mendukung upload multipart foto_kamar).
     */
    public function storeKamar(Request $request): JsonResponse
    {
        $nomor = trim((string)$request->input('nomor', ''));
        $tipe = trim((string)$request->input('tipe', ''));
        $harga = trim((string)$request->input('harga', ''));
        $fasilitas = trim((string)$request->input('fasilitas', ''));

        $errors = [];

        if ($nomor === '') {
            $errors[] = 'Nomor kamar tidak boleh kosong.';
        } elseif ($this->kamarRepo->existsByNomor($nomor)) {
            $errors[] = 'Nomor Kamar sudah terdaftar, silakan gunakan nomor lain.';
        }

        if ($tipe === '') {
            $errors[] = 'Tipe kamar wajib dipilih.';
        }

        if ($harga === '') {
            $errors[] = 'Harga sewa tidak boleh kosong.';
        } elseif (!is_numeric($harga) || (float)$harga <= 0) {
            $errors[] = 'Harga sewa harus berupa angka positif lebih dari 0.';
        }

        $fotoKamar = null;
        if (empty($errors) && $request->hasFile('foto_kamar')) {
            try {
                $fotoKamar = $this->storage->store($request->file('foto_kamar'), 'kamar');
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $this->storage->delete($fotoKamar);
            return response()->json([
                'success' => false,
                'message' => 'Validasi data kamar gagal.',
                'errors' => $errors,
            ], 422);
        }

        $saved = $this->kamarRepo->save($nomor, $tipe, (float)$harga, $fasilitas !== '' ? $fasilitas : null, $fotoKamar);
        if (!$saved) {
            $this->storage->delete($fotoKamar);
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan data kamar.',
            ], 500);
        }

        $createdId = (int)$this->db->lastInsertId();
        $created = $createdId > 0 ? $this->kamarRepo->find($createdId) : null;

        return response()->json([
            'success' => true,
            'message' => "Kamar nomor {$nomor} berhasil ditambahkan.",
            'data' => $created ? $this->formatKamar($created) : null,
        ], 201);
    }

    /**
     * GET /api/penghuni
     * Mengembalikan daftar penghuni aktif beserta informasi kamar dan URL foto_ktp.
     */
    public function listPenghuni(): JsonResponse
    {
        $penghunis = $this->penghuniRepo->allActive();
        $data = array_map(fn(array $penghuni) => $this->formatPenghuni($penghuni), $penghunis);

        return response()->json([
            'success' => true,
            'count' => count($data),
            'data' => $data,
        ], 200);
    }

    /**
     * POST /api/penghuni
     * Check-in penghuni baru via API (mendukung upload multipart foto_ktp).
     */
    public function storePenghuni(Request $request): JsonResponse
    {
        $namaLengkap = trim((string)$request->input('nama_lengkap', ''));
        $nik = trim((string)$request->input('nik', ''));
        $noHp = trim((string)$request->input('no_hp', ''));
        $kamarId = (int)$request->input('kamar_id', 0);
        $tglMasuk = trim((string)$request->input('tgl_masuk', ''));

        $errors = [];

        if ($namaLengkap === '') {
            $errors[] = 'Nama lengkap penghuni wajib diisi.';
        }

        if ($nik === '') {
            $errors[] = 'Nomor Induk Kependudukan (NIK) wajib diisi.';
        } elseif (!preg_match('/^[0-9]{16,}$/', $nik)) {
            $errors[] = 'NIK harus berupa angka dengan panjang minimal 16 digit.';
        }

        if ($noHp === '') {
            $errors[] = 'Nomor HP/WhatsApp wajib diisi.';
        } elseif (!preg_match('/^[0-9]+$/', $noHp)) {
            $errors[] = 'Format nomor HP hanya boleh berisi angka (tanpa spasi atau tanda hubung).';
        }

        if ($kamarId <= 0) {
            $errors[] = 'Silakan pilih kamar yang tersedia.';
        } else {
            $kamar = $this->kamarRepo->find($kamarId);
            if (!$kamar || $kamar['status'] !== 'tersedia') {
                $errors[] = 'Kamar yang dipilih tidak valid atau sudah terisi.';
            }
        }

        if ($tglMasuk === '') {
            $errors[] = 'Tanggal masuk wajib diisi.';
        }

        $fotoKtp = null;
        if (empty($errors) && $request->hasFile('foto_ktp')) {
            try {
                $fotoKtp = $this->storage->store($request->file('foto_ktp'), 'ktp');
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $this->storage->delete($fotoKtp);
            return response()->json([
                'success' => false,
                'message' => 'Validasi data check-in penghuni gagal.',
                'errors' => $errors,
            ], 422);
        }

        $success = $this->penghuniRepo->checkIn($kamarId, $namaLengkap, $noHp, $nik, $tglMasuk, $fotoKtp);
        if (!$success) {
            $this->storage->delete($fotoKtp);
            return response()->json([
                'success' => false,
                'message' => 'Proses check-in gagal. Kamar mungkin sudah terisi.',
            ], 422);
        }

        $createdId = (int)$this->db->lastInsertId();
        $created = $createdId > 0 ? $this->penghuniRepo->find($createdId) : null;

        return response()->json([
            'success' => true,
            'message' => "Penghuni {$namaLengkap} berhasil check-in.",
            'data' => $created ? $this->formatPenghuni($created) : null,
        ], 201);
    }

    /**
     * POST /api/penghuni/checkout/{id}
     * Memproses checkout penghuni aktif dan mengembalikan status kamar menjadi tersedia.
     */
    public function checkoutPenghuni(int $id): JsonResponse
    {
        $penghuni = $this->penghuniRepo->find($id);
        if (!$penghuni) {
            return response()->json([
                'success' => false,
                'message' => 'Data penghuni tidak ditemukan.',
            ], 404);
        }

        if (($penghuni['status_sewa'] ?? '') !== 'aktif') {
            return response()->json([
                'success' => false,
                'message' => 'Penghuni sudah berstatus selesai (checkout).',
            ], 422);
        }

        $checkedOut = $this->penghuniRepo->checkOut($id);
        if (!$checkedOut) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses checkout penghuni.',
            ], 500);
        }

        $updated = $this->penghuniRepo->find($id);

        return response()->json([
            'success' => true,
            'message' => "Checkout penghuni {$penghuni['nama_lengkap']} berhasil.",
            'data' => $updated ? $this->formatPenghuni($updated) : null,
        ], 200);
    }

    private function formatKamar(array $kamar): array
    {
        $foto = $kamar['foto_kamar'] ?? null;
        $kamar['foto_kamar_url'] = $foto ? url('/files/' . ltrim($foto, '/')) : null;
        return $kamar;
    }

    private function formatPenghuni(array $penghuni): array
    {
        $foto = $penghuni['foto_ktp'] ?? null;
        $penghuni['foto_ktp_url'] = $foto ? url('/files/' . ltrim($foto, '/')) : null;
        return $penghuni;
    }
}

