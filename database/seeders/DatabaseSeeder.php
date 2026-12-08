<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (DB::table('users')->where('email', 'admin@kostgriya.test')->doesntExist()) {
            DB::table('users')->insert([
                'name' => 'Admin Kost Griya',
                'email' => 'admin@kostgriya.test',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (DB::table('kamar')->count() === 0) {
            DB::table('kamar')->insert([
                ['id' => 1, 'nomor' => '101', 'tipe' => 'Standard', 'harga' => 800000.00, 'fasilitas' => 'Kasur busa single, lemari pakaian 1 pintu, kamar mandi luar, kipas angin, Wi-Fi 50 Mbps', 'status' => 'terisi'],
                ['id' => 2, 'nomor' => '102', 'tipe' => 'Standard', 'harga' => 850000.00, 'fasilitas' => 'Kasur single empuk, lemari pakaian 2 pintu, jendela ventilasi luas, kamar mandi luar, Wi-Fi', 'status' => 'tersedia'],
                ['id' => 3, 'nomor' => '201', 'tipe' => 'Deluxe', 'harga' => 1200000.00, 'fasilitas' => 'Kasur springbed single, lemari 2 pintu, meja belajar, AC 1/2 PK, kamar mandi dalam, Wi-Fi', 'status' => 'terisi'],
                ['id' => 4, 'nomor' => '202', 'tipe' => 'Deluxe', 'harga' => 1250000.00, 'fasilitas' => 'Kasur springbed queen, meja belajar & kursi ergonomis, kamar mandi dalam, AC, Wi-Fi', 'status' => 'tersedia'],
                ['id' => 5, 'nomor' => '301', 'tipe' => 'VIP', 'harga' => 1700000.00, 'fasilitas' => 'Kasur king size, smart TV 32 inch, kulkas mini, water heater, AC 1 PK, balkon jemuran pribadi', 'status' => 'terisi'],
                ['id' => 6, 'nomor' => '302', 'tipe' => 'VIP', 'harga' => 1800000.00, 'fasilitas' => 'Kasur king size, smart TV 43 inch, kulkas mini, water heater, AC 1 PK, pantry mini, balkon', 'status' => 'tersedia'],
            ]);
        }

        if (DB::table('penghuni')->count() === 0) {
            DB::table('penghuni')->insert([
                ['id' => 1, 'kamar_id' => 1, 'nama_lengkap' => 'Budi Santoso', 'nik' => '3201123456780002', 'no_hp' => '082198765432', 'tgl_masuk' => '2026-01-10', 'tgl_keluar' => null, 'status_sewa' => 'aktif'],
                ['id' => 2, 'kamar_id' => 3, 'nama_lengkap' => 'Ahmad Fauzi', 'nik' => '3507123456780001', 'no_hp' => '081234567890', 'tgl_masuk' => '2026-01-15', 'tgl_keluar' => null, 'status_sewa' => 'aktif'],
                ['id' => 3, 'kamar_id' => 5, 'nama_lengkap' => 'Siti Rahmawati', 'nik' => '3302123456780003', 'no_hp' => '085712341234', 'tgl_masuk' => '2026-02-01', 'tgl_keluar' => null, 'status_sewa' => 'aktif'],
                ['id' => 4, 'kamar_id' => 2, 'nama_lengkap' => 'Dimas Pratama', 'nik' => '3578123456780004', 'no_hp' => '081398761122', 'tgl_masuk' => '2025-08-01', 'tgl_keluar' => '2025-12-31', 'status_sewa' => 'selesai'],
            ]);
        }
    }
}
