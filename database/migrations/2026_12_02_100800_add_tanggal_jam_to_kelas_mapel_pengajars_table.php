<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kelas_mapel_pengajars')) {
            Schema::table('kelas_mapel_pengajars', function (Blueprint $table) {
                if (!Schema::hasColumn('kelas_mapel_pengajars', 'tanggal_mulai')) {
                    $table->date('tanggal_mulai')->nullable()->after('jadwal_keterangan');
                }
                if (!Schema::hasColumn('kelas_mapel_pengajars', 'tanggal_selesai')) {
                    $table->date('tanggal_selesai')->nullable()->after('tanggal_mulai');
                }
                if (!Schema::hasColumn('kelas_mapel_pengajars', 'jam')) {
                    $table->string('jam', 50)->nullable()->after('tanggal_selesai');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kelas_mapel_pengajars')) {
            Schema::table('kelas_mapel_pengajars', function (Blueprint $table) {
                $cols = array_filter(['tanggal_mulai', 'tanggal_selesai', 'jam'], fn ($c) => Schema::hasColumn('kelas_mapel_pengajars', $c));
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
