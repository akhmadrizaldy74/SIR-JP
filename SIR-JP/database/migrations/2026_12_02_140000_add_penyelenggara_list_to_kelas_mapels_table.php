<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas_mapels', function (Blueprint $table) {
            if (!Schema::hasColumn('kelas_mapels', 'penyelenggara_list')) {
                $table->json('penyelenggara_list')->nullable()->after('penyelenggara_nama');
            }
        });
    }

    public function down(): void
    {
        Schema::table('kelas_mapels', function (Blueprint $table) {
            if (Schema::hasColumn('kelas_mapels', 'penyelenggara_list')) {
                $table->dropColumn('penyelenggara_list');
            }
        });
    }
};
