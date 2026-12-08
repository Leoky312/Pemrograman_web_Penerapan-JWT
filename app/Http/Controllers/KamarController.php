<?php

namespace App\Http\Controllers;

use App\Core\StorageService;
use App\Repositories\KamarRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * KamarController - Mengatur alur logika CRUD Kamar
 */
class KamarController extends Controller
{
    private KamarRepository $kamarRepo;
    private StorageService $storage;

    public function __construct(?KamarRepository $repo = null, ?StorageService $storage = null)
    {
        $this->kamarRepo = $repo ?? new KamarRepository();
        $this->storage = $storage ?? new StorageService();
    }

    /**
     * Menampilkan daftar seluruh kamar dengan fitur pencarian dan filter status
     * Sesuai Tugas Anggota 3 (Fitur Filter & Search)
     */
    public function index(Request $request): View
    {
        $keyword = trim((string)$request->query('keyword', ''));
        $status = trim((string)$request->query('status', ''));

        if ($keyword !== '' || $status !== '') {
            $kamars = $this->kamarRepo->search($keyword, $status);
        } else {
            $kamars = $this->kamarRepo->all();
        }

        return view('kamar.index', [
            'title' => 'Daftar Kamar Kost - Griya Mandiri',
            'kamars' => $kamars,
            'keyword' => $keyword,
            'status' => $status,
        ]);
    }

    /**
     * Menampilkan form penambahan kamar baru
     */
    public function create(Request $request): View
    {
        $old = $request->session()->get('old_input', []);

        return view('kamar.create', [
            'title' => 'Tambah Kamar Baru - Griya Mandiri',
            'old' => is_array($old) ? $old : [],
        ]);
    }

    /**
     * Memproses penyimpanan kamar baru (Post/Redirect/Get)
     */
    public function store(Request $request): RedirectResponse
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
            return redirect('/kamar/tambah')
                ->with('flash_error', implode('<br>', $errors))
                ->with('old_input', $request->except(['foto_kamar']));
        }

        $this->kamarRepo->save($nomor, $tipe, (float)$harga, $fasilitas, $fotoKamar);

        return redirect('/kamar')
            ->with('flash_success', 'Data Kamar <strong>' . htmlspecialchars($nomor) . '</strong> berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit data kamar
     */
    public function edit(Request $request, ?string $id = null): View|RedirectResponse
    {
        $kamarId = (int)($id ?? $request->query('id', 0));
        $kamar = $this->kamarRepo->find($kamarId);

        if (!$kamar) {
            return redirect('/kamar')
                ->with('flash_error', 'Data kamar yang dicari tidak ditemukan.');
        }

        return view('kamar.edit', [
            'title' => 'Edit Kamar ' . htmlspecialchars($kamar['nomor']) . ' - Griya Mandiri',
            'kamar' => $kamar,
        ]);
    }

    /**
     * Memproses update data kamar (Post/Redirect/Get)
     */
    public function update(Request $request, ?string $id = null): RedirectResponse
    {
        $kamarId = (int)($id ?? $request->input('id', 0));
        $kamar = $this->kamarRepo->find($kamarId);

        if (!$kamar) {
            return redirect('/kamar')
                ->with('flash_error', 'Data kamar tidak ditemukan untuk diperbarui.');
        }

        $nomor = trim((string)$request->input('nomor', ''));
        $tipe = trim((string)$request->input('tipe', ''));
        $harga = trim((string)$request->input('harga', ''));
        $fasilitas = trim((string)$request->input('fasilitas', ''));
        $status = trim((string)$request->input('status', $kamar['status']));

        $errors = [];

        if ($nomor === '') {
            $errors[] = 'Nomor kamar tidak boleh kosong.';
        } elseif ($this->kamarRepo->existsByNomor($nomor, $kamarId)) {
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

        if (!in_array($status, ['tersedia', 'terisi'], true)) {
            $status = $kamar['status'];
        }

        $newFotoKamar = null;
        if (empty($errors) && $request->hasFile('foto_kamar')) {
            try {
                $newFotoKamar = $this->storage->store($request->file('foto_kamar'), 'kamar');
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }

        if (!empty($errors)) {
            $this->storage->delete($newFotoKamar);
            return redirect('/kamar/edit/' . $kamarId)
                ->with('flash_error', implode('<br>', $errors));
        }

        $updated = $this->kamarRepo->update($kamarId, $nomor, $tipe, (float)$harga, $fasilitas, $status, $newFotoKamar);
        if ($updated && $newFotoKamar !== null && !empty($kamar['foto_kamar'])) {
            $this->storage->delete($kamar['foto_kamar']);
        }

        return redirect('/kamar')
            ->with('flash_success', 'Perubahan data Kamar <strong>' . htmlspecialchars($nomor) . '</strong> berhasil disimpan.');
    }

    /**
     * Memproses penghapusan data kamar dengan proteksi status
     */
    public function delete(Request $request, ?string $id = null): RedirectResponse
    {
        $kamarId = (int)($id ?? $request->input('id', $request->query('id', 0)));
        $kamar = $this->kamarRepo->find($kamarId);

        if (!$kamar) {
            return redirect('/kamar')
                ->with('flash_error', 'Data kamar yang akan dihapus tidak ditemukan.');
        }

        // Proteksi Penting: Cek status kamar, tolak hapus jika status masih 'terisi'
        if ($kamar['status'] === 'terisi') {
            return redirect('/kamar')
                ->with('flash_error', 'Kamar <strong>' . htmlspecialchars($kamar['nomor']) . '</strong> tidak dapat dihapus karena status masih <strong>Terisi</strong>.');
        }

        $deleted = $this->kamarRepo->delete($kamarId);
        if ($deleted && !empty($kamar['foto_kamar'])) {
            $this->storage->delete($kamar['foto_kamar']);
        }

        return redirect('/kamar')
            ->with('flash_success', 'Data Kamar <strong>' . htmlspecialchars($kamar['nomor']) . '</strong> berhasil dihapus.');
    }
}
