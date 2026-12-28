<?php

namespace Tests\Feature;

use App\Models\RekapVerifikasi;
use App\Models\User;
use App\Models\Widyaiswara;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    public function test_unauthenticated_users_cannot_access_protected_endpoints(): void
    {
        $protected = [
            '/dashboard',
            '/users',
            '/widyaiswara',
            '/penyelenggara',
            '/rekapitulasi',
            '/laporan/export/excel-individu/1',
        ];

        foreach ($protected as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_keuangan_cannot_escalate_privileges_to_admin_or_kapus_actions(): void
    {
        $keuangan = User::where('role', 'keuangan')->first() ?? User::factory()->create([
            'role' => 'keuangan',
            'roles' => ['Keuangan'],
            'status' => 'Aktif',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($keuangan)->withSession(['active_role' => 'Keuangan']);

        $this->get('/users')->assertForbidden();
        $this->get('/widyaiswara')->assertForbidden();
        $this->get('/penyelenggara')->assertForbidden();

        $wi = Widyaiswara::first();
        if ($wi) {
            $this->post("/rekapitulasi/verifikasi/{$wi->id}", [
                'bulan' => 12,
                'tahun' => 2026,
                'status' => 'Disetujui',
            ])->assertForbidden();
        }
    }

    public function test_kapus_cannot_escalate_privileges_to_admin_or_keuangan_actions(): void
    {
        $kapus = User::where('role', 'kepala_pusat')->first() ?? User::factory()->create([
            'role' => 'kepala_pusat',
            'roles' => ['Kepala Pusat'],
            'status' => 'Aktif',
            'password' => Hash::make('password123'),
        ]);

        $this->actingAs($kapus)->withSession(['active_role' => 'Kepala Pusat']);

        $this->get('/users')->assertForbidden();
        $this->get('/widyaiswara')->assertForbidden();
        $this->get('/penyelenggara')->assertForbidden();

        $this->post('/rekapitulasi/update-jp-konversi/1', [
            'jumlah_jp' => 10,
            'jp_dibayarkan' => 0,
        ])->assertForbidden();
    }

    public function test_sensitive_user_attributes_are_hidden_and_not_leaked_in_responses(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::factory()->create([
            'role' => 'admin',
            'roles' => ['Administrator'],
            'status' => 'Aktif',
            'password' => Hash::make('password123'),
        ]);
        $this->assertNotNull($admin);

        $array = $admin->toArray();
        $this->assertArrayNotHasKey('password', $array);
        $this->assertArrayNotHasKey('remember_token', $array);

        $response = $this->actingAs($admin)->get('/users');
        $response->assertOk();
        $response->assertDontSee($admin->password, false);
        $response->assertHeader('X-Frame-Options');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_sqli_payloads_in_search_inputs_do_not_error_or_bypass(): void
    {
        $admin = User::where('role', 'admin')->first() ?? User::factory()->create([
            'role' => 'admin',
            'roles' => ['Administrator'],
            'status' => 'Aktif',
            'password' => Hash::make('password123'),
        ]);
        $this->actingAs($admin);

        $this->get('/users?search=' . urlencode("' OR '1'='1"))->assertOk();
        $this->get('/rekapitulasi?search=' . urlencode("' UNION SELECT 1,2,3 --"))->assertOk();
    }
}
