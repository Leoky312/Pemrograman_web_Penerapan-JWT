<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Repository Kamar - Menangani interaksi langsung dengan database tabel `kamar`
 */
class KamarRepository
{
    private PDO $db;

    public function __construct(?PDO $pdo = null)
    {
        $this->db = $pdo ?? DB::connection()->getPdo();
    }

    /**
     * Mengambil seluruh data kamar dari database
     */
    public function all(): array
    {
        $stmt = $this->db->query("SELECT * FROM kamar ORDER BY id DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mencari dan memfilter data kamar berdasarkan nomor/tipe dan status ketersediaan
     * Sesuai Tugas Anggota 3 (Filter & Search)
     */
    public function search(?string $keyword = null, ?string $status = null): array
    {
        $sql = "SELECT * FROM kamar WHERE 1=1";
        $params = [];

        if ($keyword !== null && trim($keyword) !== '') {
            $keyword = trim($keyword);
            $sql .= " AND (nomor LIKE ? OR tipe LIKE ?)";
            $params[] = "%{$keyword}%";
            $params[] = "%{$keyword}%";
        }

        if ($status !== null && in_array($status, ['tersedia', 'terisi'], true)) {
            $sql .= " AND status = ?";
            $params[] = $status;
        }

        $sql .= " ORDER BY id DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Mengambil satu data kamar berdasarkan ID
     */
    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM kamar WHERE id = ?");
        $stmt->execute([$id]);
        $kamar = $stmt->fetch(PDO::FETCH_ASSOC);
        return $kamar ?: null;
    }

    /**
     * Memeriksa apakah nomor kamar sudah pernah terdaftar
     */
    public function existsByNomor(string $nomor, ?int $excludeId = null): bool
    {
        if ($excludeId !== null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM kamar WHERE nomor = ? AND id != ?");
            $stmt->execute([$nomor, $excludeId]);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM kamar WHERE nomor = ?");
            $stmt->execute([$nomor]);
        }
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Menyimpan data kamar baru ke dalam database
     */
    public function save(string $nomor, string $tipe, float $harga, ?string $fasilitas, ?string $fotoKamar = null): bool
    {
        $stmt = $this->db->prepare("
            INSERT INTO kamar (nomor, tipe, harga, fasilitas, foto_kamar, status)
            VALUES (?, ?, ?, ?, ?, 'tersedia')
        ");
        return $stmt->execute([$nomor, $tipe, $harga, $fasilitas, $fotoKamar]);
    }

    /**
     * Memperbarui data kamar yang sudah ada
     */
    public function update(int $id, string $nomor, string $tipe, float $harga, ?string $fasilitas, ?string $status = null, ?string $fotoKamar = null): bool
    {
        if ($status !== null && $fotoKamar !== null) {
            $stmt = $this->db->prepare("
                UPDATE kamar
                SET nomor = ?, tipe = ?, harga = ?, fasilitas = ?, status = ?, foto_kamar = ?
                WHERE id = ?
            ");
            return $stmt->execute([$nomor, $tipe, $harga, $fasilitas, $status, $fotoKamar, $id]);
        }

        if ($status !== null) {
            $stmt = $this->db->prepare("
                UPDATE kamar
                SET nomor = ?, tipe = ?, harga = ?, fasilitas = ?, status = ?
                WHERE id = ?
            ");
            return $stmt->execute([$nomor, $tipe, $harga, $fasilitas, $status, $id]);
        }

        if ($fotoKamar !== null) {
            $stmt = $this->db->prepare("
                UPDATE kamar
                SET nomor = ?, tipe = ?, harga = ?, fasilitas = ?, foto_kamar = ?
                WHERE id = ?
            ");
            return $stmt->execute([$nomor, $tipe, $harga, $fasilitas, $fotoKamar, $id]);
        }

        $stmt = $this->db->prepare("
            UPDATE kamar
            SET nomor = ?, tipe = ?, harga = ?, fasilitas = ?
            WHERE id = ?
        ");
        return $stmt->execute([$nomor, $tipe, $harga, $fasilitas, $id]);
    }

    /**
     * Menghapus record kamar berdasarkan ID
     */
    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM kamar WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
