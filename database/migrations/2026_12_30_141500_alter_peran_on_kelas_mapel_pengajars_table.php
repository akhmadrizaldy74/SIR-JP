<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE kelas_mapel_pengajars MODIFY COLUMN peran VARCHAR(50) NOT NULL DEFAULT 'widyaiswara'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE kelas_mapel_pengajars MODIFY COLUMN peran ENUM('widyaiswara','narasumber','coach','mentor','evaluator') NOT NULL DEFAULT 'widyaiswara'");
    }
};
