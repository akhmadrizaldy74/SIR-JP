<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('penyelenggaras')) {
            Schema::create('penyelenggaras', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('nip')->nullable();
                $table->string('jabatan')->nullable();
                $table->string('instansi')->nullable();
                $table->string('nomor_telepon')->nullable();
                $table->string('email')->nullable();
                $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif');
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::table('kelas_mapels', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas_mapels', 'penyelenggara_id')) {
                $table->foreignId('penyelenggara_id')->nullable()->after('ada_kelompok')->constrained('penyelenggaras')->nullOnDelete();
            }
            if (!Schema::hasColumn('kelas_mapels', 'penyelenggara_nama')) {
                $table->string('penyelenggara_nama')->nullable()->after('penyelenggara_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kelas_mapels', function (Blueprint $table) {
            if (Schema::hasColumn('kelas_mapels', 'penyelenggara_id')) {
                $table->dropConstrainedForeignId('penyelenggara_id');
            }
            if (Schema::hasColumn('kelas_mapels', 'penyelenggara_nama')) {
                $table->dropColumn('penyelenggara_nama');
            }
        });

        Schema::dropIfExists('penyelenggaras');
    }
};
