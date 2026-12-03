<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('rekap_verifikasis')) {
            Schema::create('rekap_verifikasis', function (Blueprint $table) {
                $table->id();
                $table->foreignId('widyaiswara_id')->constrained('widyaiswaras')->cascadeOnDelete();
                $table->unsignedTinyInteger('bulan');
                $table->unsignedSmallInteger('tahun');
                $table->enum('status', ['Menunggu', 'Disetujui', 'Ditolak'])->default('Menunggu');
                $table->text('catatan')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->unique(['widyaiswara_id', 'bulan', 'tahun'], 'rekap_verif_wi_bulan_tahun_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_verifikasis');
    }
};
