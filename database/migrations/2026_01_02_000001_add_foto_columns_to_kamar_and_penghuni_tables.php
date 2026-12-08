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
        if (!Schema::hasColumn('kamar', 'foto_kamar')) {
            Schema::table('kamar', function (Blueprint $table) {
                $table->string('foto_kamar', 255)->nullable()->after('fasilitas');
            });
        }

        if (!Schema::hasColumn('penghuni', 'foto_ktp')) {
            Schema::table('penghuni', function (Blueprint $table) {
                $table->string('foto_ktp', 255)->nullable()->after('no_hp');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('kamar', 'foto_kamar')) {
            Schema::table('kamar', function (Blueprint $table) {
                $table->dropColumn('foto_kamar');
            });
        }

        if (Schema::hasColumn('penghuni', 'foto_ktp')) {
            Schema::table('penghuni', function (Blueprint $table) {
                $table->dropColumn('foto_ktp');
            });
        }
    }
};
