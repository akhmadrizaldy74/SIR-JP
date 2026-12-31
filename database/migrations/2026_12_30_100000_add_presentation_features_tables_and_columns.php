<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Widyaiswara: NPWP, PTKP, Nama/Nomor Bank, Nomor Rekening, Pangkat/Golongan Ruang
        Schema::table('widyaiswaras', function (Blueprint $table) {
            if (!Schema::hasColumn('widyaiswaras', 'npwp')) {
                $table->string('npwp', 50)->nullable()->after('nip');
            }
            if (!Schema::hasColumn('widyaiswaras', 'ptkp')) {
                $table->string('ptkp', 30)->nullable()->after('npwp');
            }
            if (!Schema::hasColumn('widyaiswaras', 'nama_bank')) {
                $table->string('nama_bank', 100)->nullable()->after('ptkp');
            }
            if (!Schema::hasColumn('widyaiswaras', 'nomor_rekening')) {
                $table->string('nomor_rekening', 60)->nullable()->after('nama_bank');
            }
            if (!Schema::hasColumn('widyaiswaras', 'pangkat_golongan')) {
                $table->string('pangkat_golongan', 100)->nullable()->after('nomor_rekening');
            }
        });

        // 2. Narasumber: disamakan dengan data WI (NIP, NPWP, PTKP, Bank, Rekening, Pangkat/Gol, Jabatan)
        Schema::table('narasumbers', function (Blueprint $table) {
            if (!Schema::hasColumn('narasumbers', 'nip')) {
                $table->string('nip', 30)->nullable()->after('nik');
            }
            if (!Schema::hasColumn('narasumbers', 'npwp')) {
                $table->string('npwp', 50)->nullable()->after('nip');
            }
            if (!Schema::hasColumn('narasumbers', 'ptkp')) {
                $table->string('ptkp', 30)->nullable()->after('npwp');
            }
            if (!Schema::hasColumn('narasumbers', 'nama_bank')) {
                $table->string('nama_bank', 100)->nullable()->after('ptkp');
            }
            if (!Schema::hasColumn('narasumbers', 'nomor_rekening')) {
                $table->string('nomor_rekening', 60)->nullable()->after('nama_bank');
            }
            if (!Schema::hasColumn('narasumbers', 'pangkat_golongan')) {
                $table->string('pangkat_golongan', 100)->nullable()->after('nomor_rekening');
            }
            if (!Schema::hasColumn('narasumbers', 'jabatan')) {
                $table->string('jabatan', 255)->nullable()->after('pangkat_golongan');
            }
        });

        // 3. Penyelenggara: Pangkat/Golongan Ruang
        Schema::table('penyelenggaras', function (Blueprint $table) {
            if (!Schema::hasColumn('penyelenggaras', 'pangkat_golongan')) {
                $table->string('pangkat_golongan', 100)->nullable()->after('nip');
            }
        });

        // 4. Konversi JP: file bukti bahan ajar (jpeg, png, pdf) & catatan verifikasi
        Schema::table('konversi_jps', function (Blueprint $table) {
            if (!Schema::hasColumn('konversi_jps', 'file_bukti')) {
                $table->string('file_bukti', 255)->nullable()->after('nomor_sk');
            }
        });

        // 5. Angkatan (Lemari Arsip GDrive & Checklist Kelengkapan untuk Learning Journey)
        Schema::table('angkatans', function (Blueprint $table) {
            if (!Schema::hasColumn('angkatans', 'gdrive_link')) {
                $table->string('gdrive_link', 500)->nullable()->after('keterangan');
            }
            if (!Schema::hasColumn('angkatans', 'arsip_kelengkapan')) {
                $table->json('arsip_kelengkapan')->nullable()->after('gdrive_link');
            }
        });

        // 6. Tabel Sanggahan JP (WI -> Admin -> Bu Kapus -> Admin -> WI)
        if (!Schema::hasTable('sanggahan_jps')) {
            Schema::create('sanggahan_jps', function (Blueprint $table) {
                $table->id();
                $table->foreignId('widyaiswara_id')->constrained('widyaiswaras')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->integer('bulan');
                $table->integer('tahun');
                $table->decimal('jp_tercatat', 8, 2)->default(0);
                $table->decimal('jp_usulan', 8, 2)->default(0);
                $table->text('alasan');
                $table->string('file_bukti', 255)->nullable();
                $table->string('status', 50)->default('Menunggu Admin');
                // Statuses: Menunggu Admin, Diteruskan ke Kapus, Ditolak Admin, Disetujui Kapus, Ditolak Kapus, Selesai Diberitahukan
                $table->text('catatan_admin')->nullable();
                $table->foreignId('verified_admin_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_admin_at')->nullable();
                $table->text('komentar_kapus')->nullable();
                $table->foreignId('verified_kapus_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_kapus_at')->nullable();
                $table->timestamp('notified_wi_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('sanggahan_jps');

        Schema::table('angkatans', function (Blueprint $table) {
            $table->dropColumn(['gdrive_link', 'arsip_kelengkapan']);
        });
        Schema::table('konversi_jps', function (Blueprint $table) {
            $table->dropColumn(['file_bukti']);
        });
        Schema::table('penyelenggaras', function (Blueprint $table) {
            $table->dropColumn(['pangkat_golongan']);
        });
        Schema::table('narasumbers', function (Blueprint $table) {
            $table->dropColumn(['nip', 'npwp', 'ptkp', 'nama_bank', 'nomor_rekening', 'pangkat_golongan', 'jabatan']);
        });
        Schema::table('widyaiswaras', function (Blueprint $table) {
            $table->dropColumn(['npwp', 'ptkp', 'nama_bank', 'nomor_rekening', 'pangkat_golongan']);
        });
    }
};
