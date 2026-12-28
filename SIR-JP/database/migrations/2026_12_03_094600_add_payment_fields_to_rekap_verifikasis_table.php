<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekap_verifikasis', function (Blueprint $table) {
            if (!Schema::hasColumn('rekap_verifikasis', 'status_pembayaran')) {
                $table->enum('status_pembayaran', ['Belum Terbayarkan', 'Sudah Dibayarkan'])
                    ->default('Belum Terbayarkan')
                    ->after('status');
            }
            if (!Schema::hasColumn('rekap_verifikasis', 'bukti_pembayaran')) {
                $table->string('bukti_pembayaran')->nullable()->after('status_pembayaran');
            }
            if (!Schema::hasColumn('rekap_verifikasis', 'paid_by')) {
                $table->foreignId('paid_by')->nullable()->after('verified_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('rekap_verifikasis', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('paid_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('rekap_verifikasis', function (Blueprint $table) {
            if (Schema::hasColumn('rekap_verifikasis', 'paid_by')) {
                $table->dropConstrainedForeignId('paid_by');
            }
            foreach (['status_pembayaran', 'bukti_pembayaran', 'paid_at'] as $col) {
                if (Schema::hasColumn('rekap_verifikasis', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
