<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('penghuni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kamar_id')
                ->constrained('kamar')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('nama_lengkap', 100);
            $table->string('nik', 20);
            $table->string('no_hp', 20);
            $table->date('tgl_masuk');
            $table->date('tgl_keluar')->nullable();
            $table->enum('status_sewa', ['aktif', 'selesai'])->default('aktif');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('penghuni');
    }
};
