<?php

namespace App\Http\Controllers;

use App\Core\StorageService;
use App\Repositories\KamarRepository;
use App\Repositories\PenghuniRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * PenghuniController - Mengatur alur logika Check-in, Checkout, dan Riwayat Penghuni
 * Sesuai Tugas Anggota 2 (Business Logic & Relational Data Lead)
 */
class PenghuniController extends Controller
{
    private PenghuniRepository $penghuniRepo;
    private KamarRepository $kamarRepo;
    private StorageService $storage;

    public function __construct(
        ?PenghuniRepository $repo = null,
        ?KamarRepository $kamarRepo = null,
        ?StorageService $storage = null
    ) {
        $this->penghuniRepo = $repo ?? new PenghuniRepository();
        $this->kamarRepo = $kamarRepo ?? new KamarRepository();
        $this->storage = $storage ?? new StorageService();
    }

    /**
     * Menampilkan daftar penghuni kost yang berstatus aktif
     */
    public function index(): View
    {
        $penghunis = $this->penghuniRepo->allActive();

        return view('penghuni.index', [
            'title' => 'Data Penghuni Aktif - Griya Mandiri',
            'penghunis' => $penghunis,
        ]);
    }

    /**
     * Menampilkan form pendaftaran penghuni baru (Check-in)
     * Hanya memuat daftar kamar yang statusnya 'tersedia'
     */
    public function create(Request $request): View
    {
        $availableRooms = $this->penghuniRepo->getAvailableRooms();
        $old = $request->session()->get('old_input', []);
        if (!is_array($old)) {
            $old = [];
        }

        if (!isset($old['kamar_id']) && $request->query('kamar_id') !== null) {
            $old['kamar_id'] = (int)$request->query('kamar_id');
        }

        return view('penghuni.create', [
            'title' => 'Check-in Penghuni Baru - Griya Mandiri',
            'availableRooms' => $availableRooms,
            'old' => $old,
        ]);
    }

    /**
     * Memproses penyimpanan data check-in penghuni baru (Pola Post/Redirect/Get)
     */
    public function store(Request $request): RedirectResponse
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
            return redirect('/penghuni/tambah')
                ->with('flash_error', implode('<br>', $errors))
                ->with('old_input', $request->except(['foto_ktp']));
        }

        $success = $this->penghuniRepo->checkIn($kamarId, $namaLengkap, $noHp, $nik, $tglMasuk, $fotoKtp);

        if (!$success) {
            $this->storage->delete($fotoKtp);
            return redirect('/penghuni/tambah')
                ->with('flash_error', 'Gagal memproses check-in. Kamar yang dipilih mungkin baru saja ditempati.')
                ->with('old_input', $request->except(['foto_ktp']));
        }

        return redirect('/penghuni')
            ->with('flash_success', 'Check-in penghuni <strong>' . htmlspecialchars($namaLengkap) . '</strong> berhasil diproses. Status kamar otomatis diperbarui menjadi <strong>Terisi</strong>.');
    }

    /**
     * Memproses checkout penghuni dan mengembalikan status kamar menjadi tersedia
     */
    public function checkout(Request $request, ?string $id = null): RedirectResponse
    {
        $penghuniId = (int)($id ?? $request->input('penghuni_id', $request->input('id', $request->query('id', 0))));
        $kamarId = $request->input('kamar_id') !== null ? (int)$request->input('kamar_id') : null;
        $tglKeluarInput = trim((string)$request->input('tgl_keluar', ''));
        $tglKeluar = $tglKeluarInput !== '' ? $tglKeluarInput : date('Y-m-d');

        if ($penghuniId <= 0) {
            return redirect('/penghuni')
                ->with('flash_error', 'Identitas penghuni tidak valid untuk proses checkout.');
        }

        $penghuni = $this->penghuniRepo->find($penghuniId);
        if (!$penghuni || $penghuni['status_sewa'] !== 'aktif') {
            return redirect('/penghuni')
                ->with('flash_error', 'Data penghuni tidak ditemukan atau sudah tidak berstatus aktif.');
        }

        $kamarIdToFree = $kamarId ?? (int)$penghuni['kamar_id'];
        $success = $this->penghuniRepo->checkOut($penghuniId, $kamarIdToFree, $tglKeluar);

        if ($success) {
            $nama = htmlspecialchars($penghuni['nama_lengkap']);
            $nomorKamar = htmlspecialchars($penghuni['nomor_kamar'] ?? '');
            return redirect('/penghuni')
                ->with('flash_success', "Penghuni <strong>{$nama}</strong> berhasil di-checkout. Status Kamar <strong>{$nomorKamar}</strong> kini kembali <strong>Tersedia</strong>.");
        }

        return redirect('/penghuni')
            ->with('flash_error', 'Terjadi kesalahan saat memproses checkout penghuni.');
    }
}
