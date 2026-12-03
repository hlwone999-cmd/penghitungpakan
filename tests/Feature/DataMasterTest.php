<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BahanPakan;
use App\Models\KategoriBahan;
use App\Models\Nutrisi;
use App\Models\Referensi;
use App\Models\Ternak;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataMasterTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@feedformulation.test')->first();
    }

    public function test_database_awal_memenuhi_ketentuan_tugas(): void
    {
        $this->assertGreaterThanOrEqual(20, BahanPakan::count());
        $this->assertGreaterThanOrEqual(10, Nutrisi::count());
        foreach (['HJ', 'EN', 'PR', 'MN', 'AA', 'TB'] as $k) {
            $this->assertGreaterThan(0, KategoriBahan::where('kode', $k)->first()->bahan()->count(), "Kategori {$k} kosong");
        }
        // setiap bahan memiliki referensi sumber
        $this->assertSame(0, BahanPakan::whereNull('referensi_id')->whereNull('sumber')->count());
    }

    public function test_nilai_kosong_tidak_disimpan_sebagai_nol_dan_tercatat_di_audit_log(): void
    {
        $this->actingAs($this->admin())->post(route('bahan.store'), [
            'kode' => 'UJI-01', 'nama' => 'Bahan Uji', 'kategori_id' => KategoriBahan::first()->id, 'referensi_id' => Referensi::first()->id,
            'basis' => 'DM', 'peruntukan' => 'semua', 'harga' => 1000,
            'nilai' => ['BK' => 88, 'PK' => 12.5, 'LK' => '', 'SK' => null],
        ])->assertRedirect();
        $b = BahanPakan::where('kode', 'UJI-01')->first();
        $this->assertSame(['BK' => 88.0, 'PK' => 12.5], $b->nilaiNutrisi());
        $this->assertTrue(AuditLog::where('model_type', 'BahanPakan')->where('model_id', $b->id)->where('aksi', 'created')->exists());
    }

    public function test_sumber_data_wajib_dan_bk_wajib(): void
    {
        $this->actingAs($this->admin())->post(route('bahan.store'), [
            'kode' => 'UJI-02', 'nama' => 'Tanpa sumber', 'kategori_id' => KategoriBahan::first()->id, 'basis' => 'DM', 'peruntukan' => 'semua', 'harga' => 1000,
            'nilai' => ['PK' => 10],
        ])->assertSessionHasErrors(['sumber', 'nilai.BK']);
    }

    public function test_kebutuhan_lintas_spesies_ditolak(): void
    {
        $ayam = Ternak::where('jenis_ternak', 'non_ruminansia')->first();
        $fase = $ayam->fase()->first();
        $tdn = Nutrisi::where('kode', 'TDN')->first();
        $this->actingAs($this->admin())->put(route('fase.update', $fase), [
            'nama_fase' => $fase->nama_fase, 'basis' => 'AF',
            'kebutuhan' => [$tdn->id => ['min' => 70, 'max' => null, 'referensi_id' => Referensi::first()->id]],
        ])->assertSessionHasErrors("kebutuhan.{$tdn->id}.min");
    }

    public function test_verifikasi_data_bahan(): void
    {
        $b = BahanPakan::first();
        $this->actingAs($this->admin())->post(route('bahan.verifikasi', $b))->assertRedirect();
        $b->refresh();
        $this->assertTrue($b->terverifikasi);
        $this->assertSame(0, $b->komposisi()->where('terverifikasi', false)->count());
        $this->assertTrue(AuditLog::where('aksi', 'verified')->exists());
    }

    public function test_semua_halaman_utama_dapat_dibuka_admin(): void
    {
        $this->actingAs($this->admin());
        $b = BahanPakan::first();
        $t = Ternak::first();
        foreach ([
            route('dashboard'), route('bahan.index'), route('bahan.show', $b), route('bahan.create'), route('bahan.edit', $b),
            route('ternak.index'), route('ternak.show', $t), route('ternak.create'), route('fase.create', $t), route('fase.edit', $t->fase()->first()),
            route('referensi.index'), route('referensi.create'), route('nutrisi.index'), route('nutrisi.create'),
            route('formulasi.index'), route('formulasi.create'), route('perbandingan.index'), route('laporan.index'),
            route('admin.users.index'), route('admin.users.create'), route('admin.roles.index'), route('admin.roles.create'), route('admin.audit'),
            route('profile.edit'),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
