<?php

namespace Tests\Feature;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function user(string $role): User
    {
        return User::where('email', "{$role}@feedformulation.test")->first();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('bahan.index'))->assertRedirect(route('login'));
    }

    public function test_mahasiswa_dapat_melihat_data_dan_simulasi_tetapi_tidak_menyimpan(): void
    {
        $m = $this->user('mahasiswa');
        $this->actingAs($m)->get(route('bahan.index'))->assertOk();
        $this->get(route('formulasi.create'))->assertOk();
        $fase = FaseProduksi::first();
        $bahan = BahanPakan::untukJenis($fase->ternak->jenis_ternak)->limit(4)->get()->map(fn ($b) => ['id' => $b->id, 'harga' => $b->harga])->all();
        $this->postJson(route('formulasi.optimasi'), ['fase_id' => $fase->id, 'bahan' => $bahan])->assertOk();
        $this->postJson(route('formulasi.store'), ['fase_id' => $fase->id, 'bahan' => $bahan, 'metode' => 'LP'])->assertForbidden();
        $this->get(route('bahan.create'))->assertForbidden();
        $this->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.audit'))->assertForbidden();
    }

    public function test_nutrisionis_dapat_mengelola_data_tetapi_bukan_pengguna(): void
    {
        $n = $this->user('nutrisionis');
        $this->actingAs($n)->get(route('bahan.create'))->assertOk();
        $this->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_admin_dapat_membuat_peran_kustom(): void
    {
        $a = $this->user('admin');
        $this->actingAs($a)->post(route('admin.roles.store'), ['name' => 'asisten', 'permissions' => ['data.lihat', 'formulasi.simulasi', 'formulasi.simpan']])->assertRedirect();
        $u = User::factory()->create();
        $u->assignRole('asisten');
        $this->assertTrue($u->fresh()->can('formulasi.simpan'));
        $this->assertFalse($u->fresh()->can('data.kelola'));
    }

    public function test_registrasi_mendapat_peran_mahasiswa(): void
    {
        $this->post('/register', ['name' => 'Baru', 'email' => 'baru@example.com', 'password' => 'password', 'password_confirmation' => 'password']);
        $this->assertTrue(User::where('email', 'baru@example.com')->first()->hasRole('mahasiswa'));
    }

    public function test_akun_nonaktif_tidak_dapat_login(): void
    {
        $m = $this->user('mahasiswa');
        $m->update(['aktif' => false]);
        $this->post('/login', ['email' => $m->email, 'password' => 'password']);
        $this->assertGuest();
    }
}
