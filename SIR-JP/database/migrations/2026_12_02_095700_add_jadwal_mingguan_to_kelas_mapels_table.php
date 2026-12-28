<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kelas_mapels') && !Schema::hasColumn('kelas_mapels', 'jadwal_mingguan')) {
            Schema::table('kelas_mapels', function (Blueprint $table) {
                $table->json('jadwal_mingguan')->nullable()->after('metode_pembelajaran');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kelas_mapels') && Schema::hasColumn('kelas_mapels', 'jadwal_mingguan')) {
            Schema::table('kelas_mapels', function (Blueprint $table) {
                $table->dropColumn('jadwal_mingguan');
            });
        }
    }
};
