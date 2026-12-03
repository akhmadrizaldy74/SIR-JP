<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\JenisPelatihan;
use App\Models\TahunKurikulum;
use App\Models\Pelatihan;
use App\Models\MataPelatihan;
use Illuminate\Foundation\Testing\RefreshDatabase;

class KurikulumManagementTest extends TestCase
{
    protected function authenticateAdmin()
    {
        $user = User::where('role', 'admin')->first() ?? User::create([
            'name' => 'Admin Kurikulum Test',
            'nik' => '9999888877776666',
            'email' => 'adminkurikulum@test.com',
            'username' => 'adminkurikulum',
            'password' => bcrypt('password123'),
            'role' => 'admin',
            'roles' => ['Administrator', 'Penyelenggara'],
            'status' => 'Aktif',
        ]);
        $this->actingAs($user);
        return $user;
    }

    public function test_jenis_pelatihan_crud_and_delete()
    {
        $this->authenticateAdmin();
        $suffix = uniqid();
        $name = 'Pelatihan Uji ' . $suffix;
        $nameUpdated = 'Pelatihan Uji Update ' . $suffix;

        // 1. Index
        $response = $this->get(route('jenis-pelatihan.index'));
        $response->assertStatus(200);
        $response->assertSee('JENIS PELATIHAN');

        // 2. Store
        $storeResponse = $this->post(route('jenis-pelatihan.store'), [
            'nama_jenis' => $name,
            'status' => '1',
        ]);
        $storeResponse->assertRedirect(route('jenis-pelatihan.index'));
        $this->assertDatabaseHas('jenis_pelatihans', ['nama_jenis' => $name]);

        $jp = JenisPelatihan::where('nama_jenis', $name)->first();

        // 3. Toggle
        $toggleResponse = $this->patch(route('jenis-pelatihan.toggle', $jp->id));
        $toggleResponse->assertStatus(200);
        $toggleResponse->assertJson(['success' => true]);

        // 4. Update
        $updateResponse = $this->put(route('jenis-pelatihan.update', $jp->id), [
            'nama_jenis' => $nameUpdated,
            'status' => '1',
        ]);
        $updateResponse->assertRedirect(route('jenis-pelatihan.index'));
        $this->assertDatabaseHas('jenis_pelatihans', ['nama_jenis' => $nameUpdated]);

        // 5. Delete (Tong Sampah)
        $deleteResponse = $this->delete(route('jenis-pelatihan.destroy', $jp->id));
        $deleteResponse->assertRedirect(route('jenis-pelatihan.index'));
        $this->assertSoftDeleted('jenis_pelatihans', ['id' => $jp->id]);
    }

    public function test_tahun_kurikulum_crud_and_delete()
    {
        $this->authenticateAdmin();
        $year = '30' . rand(10, 99);
        $yearUpdated = '31' . rand(10, 99);

        // 1. Index
        $response = $this->get(route('tahun-kurikulum.index'));
        $response->assertStatus(200);
        $response->assertSee('TAHUN KURIKULUM');

        // 2. Store
        $storeResponse = $this->post(route('tahun-kurikulum.store'), [
            'tahun' => $year,
        ]);
        $storeResponse->assertRedirect(route('tahun-kurikulum.index'));
        $this->assertDatabaseHas('tahun_kurikulums', ['tahun' => $year]);

        $tk = TahunKurikulum::where('tahun', $year)->first();

        // 3. Update
        $updateResponse = $this->put(route('tahun-kurikulum.update', $tk->id), [
            'tahun' => $yearUpdated,
        ]);
        $updateResponse->assertRedirect(route('tahun-kurikulum.index'));
        $this->assertDatabaseHas('tahun_kurikulums', ['tahun' => $yearUpdated]);

        // 4. Delete (Tong Sampah)
        $deleteResponse = $this->delete(route('tahun-kurikulum.destroy', $tk->id));
        $deleteResponse->assertRedirect(route('tahun-kurikulum.index'));
        $this->assertSoftDeleted('tahun_kurikulums', ['id' => $tk->id]);
    }

    public function test_pelatihan_and_mata_pelatihan_delete_feature()
    {
        $this->authenticateAdmin();

        $uniq = uniqid();
        $pelatihan = Pelatihan::create([
            'kode_pelatihan' => 'TEST-KUR-' . $uniq,
            'nama_pelatihan' => 'Pelatihan Kurikulum Uji ' . $uniq,
            'kategori' => 'Pelatihan Teknis',
            'penyelenggara' => 'PPSDM',
            'tanggal_mulai' => now(),
            'tanggal_selesai' => now()->addDays(5),
            'status' => 'Berjalan',
        ]);

        $mapel = MataPelatihan::create([
            'pelatihan_id' => $pelatihan->id,
            'nama_mata_pelatihan' => 'Mata Diklat Uji',
            'rencana_jp' => 4,
            'tahun_kurikulum' => '2026',
        ]);

        // Toggle status pelatihan
        $togglePel = $this->patch(route('pelatihan.toggle', $pelatihan->id));
        $togglePel->assertStatus(200);
        $togglePel->assertJson(['success' => true]);

        // Delete mapel (Tong sampah)
        $delMapel = $this->delete(route('mata-pelatihan.destroy', $mapel->id));
        $delMapel->assertRedirect(route('mata-pelatihan.index'));
        $this->assertSoftDeleted('mata_pelatihans', ['id' => $mapel->id]);

        // Delete pelatihan (Tong sampah)
        $delPel = $this->delete(route('pelatihan.destroy', $pelatihan->id));
        $delPel->assertRedirect(route('pelatihan.index'));
        $this->assertSoftDeleted('pelatihans', ['id' => $pelatihan->id]);
    }

    public function test_master_data_sidebar_and_metode_pembelajaran_crud()
    {
        $this->authenticateAdmin();

        // 1. Sidebar menampilkan menu Master Data beserta 5 submenunya
        $dashRes = $this->get(route('dashboard'));
        $dashRes->assertStatus(200);
        $dashRes->assertSee('Master Data');
        $dashRes->assertSee('Tahun Kurikulum');
        $dashRes->assertSee('Jenis Pelatihan');
        $dashRes->assertSee('Nama Pelatihan');
        $dashRes->assertSee('Ruangan');
        $dashRes->assertSee('Metode Pembelajaran');

        // 2. Halaman Metode Pembelajaran memuat 4 metode default (Synchronous, Asynchronous, Klasikal, MOOC)
        $indexRes = $this->get(route('metode-pembelajaran.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Synchronous');
        $indexRes->assertSee('Asynchronous');
        $indexRes->assertSee('Klasikal');
        $indexRes->assertSee('MOOC');

        // 3. Create, Update, Toggle, Delete Metode Pembelajaran
        $nama = 'Blended Uji ' . rand(100, 999);
        $this->post(route('metode-pembelajaran.store'), [
            'nama_metode' => $nama,
            'keterangan' => 'Gabungan klasikal dan daring',
        ])->assertRedirect(route('metode-pembelajaran.index'));

        $metode = \App\Models\MetodePembelajaran::where('nama_metode', $nama)->firstOrFail();

        $namaUpdated = $nama . ' Revisi';
        $this->put(route('metode-pembelajaran.update', $metode->id), [
            'nama_metode' => $namaUpdated,
            'keterangan' => 'Keterangan revisi',
        ])->assertRedirect(route('metode-pembelajaran.index'));
        $this->assertDatabaseHas('metode_pembelajarans', ['id' => $metode->id, 'nama_metode' => $namaUpdated]);

        $this->patch(route('metode-pembelajaran.toggle', $metode->id))->assertRedirect();
        $this->assertFalse($metode->fresh()->status);

        $this->delete(route('metode-pembelajaran.destroy', $metode->id))
            ->assertRedirect(route('metode-pembelajaran.index'));
        $this->assertSoftDeleted('metode_pembelajarans', ['id' => $metode->id]);
    }

    public function test_nama_pelatihan_simple_form_without_token()
    {
        $this->authenticateAdmin();

        $nama = 'Pelatihan Sederhana ' . rand(100, 999);
        $this->post(route('pelatihan.store'), [
            'nama_pelatihan' => $nama,
            'kategori' => 'Pelatihan Fungsional',
        ])->assertRedirect(route('pelatihan.index'));

        $pel = Pelatihan::where('nama_pelatihan', $nama)->firstOrFail();
        $this->assertEquals('Pelatihan Fungsional', $pel->kategori);

        $indexRes = $this->get(route('pelatihan.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee($nama);
        $indexRes->assertDontSee('Token:');

        $namaRev = $nama . ' Updated';
        $this->put(route('pelatihan.update', $pel->id), [
            'nama_pelatihan' => $namaRev,
            'kategori' => 'Pelatihan Teknis',
        ])->assertRedirect(route('pelatihan.index'));

        $this->assertDatabaseHas('pelatihans', [
            'id' => $pel->id,
            'nama_pelatihan' => $namaRev,
            'kategori' => 'Pelatihan Teknis',
        ]);
    }

    public function test_mata_pelatihan_template_download_and_excel_import()
    {
        $this->authenticateAdmin();

        // 1. Cek tombol Unduh Template & Import tampil di halaman Mata Pelatihan
        $indexRes = $this->get(route('mata-pelatihan.index'));
        $indexRes->assertStatus(200);
        $indexRes->assertSee('Unduh Template Mata Pelatihan');
        $indexRes->assertSee('Import');

        // 2. Unduh Template Excel berhasil dan berisi dropdown dinamis dari Master Data
        $tahunBaru = '2099';
        TahunKurikulum::create(['tahun' => $tahunBaru, 'status' => true]);
        $pelatihanBaru = 'Pelatihan Dropdown Uji ' . rand(100, 999);
        Pelatihan::create([
            'kode_pelatihan' => 'PEL-DD-' . rand(100, 999),
            'nama_pelatihan' => $pelatihanBaru,
            'kategori' => 'Pelatihan Teknis',
            'penyelenggara' => 'PPSDM',
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addDays(10)->toDateString(),
            'status' => 'Berjalan',
        ]);

        $tplRes = $this->get(route('mata-pelatihan.template'));
        $tplRes->assertStatus(200);

        $downloadedPath = $tplRes->getFile()->getPathname();
        $loadedTpl = \PhpOffice\PhpSpreadsheet\IOFactory::load($downloadedPath);
        $mainSheet = $loadedTpl->getSheet(0);
        $refSheet = $loadedTpl->getSheetByName('Referensi');

        $this->assertNotNull($refSheet);
        $refValues = $refSheet->toArray();
        $refTahuns = array_column($refValues, 0);
        $refPelatihans = array_column($refValues, 1);
        $this->assertContains($tahunBaru, $refTahuns);
        $this->assertContains($pelatihanBaru, $refPelatihans);

        $this->assertEquals(
            \PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST,
            $mainSheet->getCell('A2')->getDataValidation()->getType()
        );
        $this->assertEquals(
            \PhpOffice\PhpSpreadsheet\Cell\DataValidation::TYPE_LIST,
            $mainSheet->getCell('B2')->getDataValidation()->getType()
        );

        // 3. Buat file Excel sementara berisi 1 pelatihan dengan 3 mata pelatihan (baris 2-3 kosongkan Tahun & Nama Pelatihan)
        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['Tahun', 'Nama Pelatihan', 'Mata Pelatihan', 'JP'],
            ['2026', 'Testing Import Excel', 'Algoritma', 3],
            ['', '', 'Teknik Komputer', 4],
            ['', '', 'Bahasa Asing', 5],
        ]);

        $tmpPath = sys_get_temp_dir() . '/test_import_mapel_' . uniqid() . '.xlsx';
        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save($tmpPath);

        $uploadedFile = new \Illuminate\Http\UploadedFile(
            $tmpPath,
            'Template_Mata_Pelatihan.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $importRes = $this->post(route('mata-pelatihan.import'), [
            'file' => $uploadedFile,
        ]);

        @unlink($tmpPath);

        $importRes->assertRedirect(route('mata-pelatihan.index'));
        $importRes->assertSessionHas('success');

        $pel = Pelatihan::where('nama_pelatihan', 'Testing Import Excel')->first();
        $this->assertNotNull($pel);

        $this->assertDatabaseHas('mata_pelatihans', [
            'pelatihan_id' => $pel->id,
            'tahun_kurikulum' => '2026',
            'nama_mata_pelatihan' => 'Algoritma',
            'rencana_jp' => 3,
        ]);
        $this->assertDatabaseHas('mata_pelatihans', [
            'pelatihan_id' => $pel->id,
            'tahun_kurikulum' => '2026',
            'nama_mata_pelatihan' => 'Teknik Komputer',
            'rencana_jp' => 4,
        ]);
        $this->assertDatabaseHas('mata_pelatihans', [
            'pelatihan_id' => $pel->id,
            'tahun_kurikulum' => '2026',
            'nama_mata_pelatihan' => 'Bahasa Asing',
            'rencana_jp' => 5,
        ]);
    }
}
