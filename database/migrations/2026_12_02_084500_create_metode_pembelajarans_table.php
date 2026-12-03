<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('metode_pembelajarans')) {
            Schema::create('metode_pembelajarans', function (Blueprint $table) {
                $table->id();
                $table->string('nama_metode');
                $table->string('keterangan')->nullable();
                $table->boolean('status')->default(true);
                $table->timestamps();
                $table->softDeletes();
            });

            $now = now();
            DB::table('metode_pembelajarans')->insert([
                [
                    'nama_metode' => 'Synchronous',
                    'keterangan' => 'Pembelajaran tatap maya / virtual secara langsung',
                    'status' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'nama_metode' => 'Asynchronous',
                    'keterangan' => 'Pembelajaran mandiri melalui modul dan penugasan',
                    'status' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'nama_metode' => 'Klasikal',
                    'keterangan' => 'Pembelajaran tatap muka langsung di ruang kelas',
                    'status' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    'nama_metode' => 'MOOC',
                    'keterangan' => 'Massive Open Online Course / pembelajaran daring mandiri',
                    'status' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('metode_pembelajarans');
    }
};
