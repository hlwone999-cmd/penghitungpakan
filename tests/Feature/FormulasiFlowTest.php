<?php

namespace Tests\Feature;

use App\Models\BahanPakan;
use App\Models\FaseProduksi;
use App\Models\Formulasi;
use App\Models\KomposisiNutrisiBahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormulasiFlowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function input(): array
    {
        $fase = FaseProduksi::where('nama_fase', 'Laktasi')->firstOrFail();
        $bahan = BahanPakan::whereIn('kode', ['HJ-01', 'HJ-03', 'EN-01', 'EN-02', 'PR-01', 'MN-01', 'MN-02', 'TB-01'])->get()
            ->map(fn ($b) => ['id' => $b->id, 'harga' => $b->harga, 'min' => null, 'max' => $b->kode === 'TB-01' ? 1 : null])->all();

        return ['fase_id' => $fase->id, 'bahan' => $bahan, 'total_berat' => 500];
    }

    private function nutrisionis(): User
    {
        return User::where('email', 'nutrisionis@feedformulation.test')->first();
    }

    public function test_alur_lengkap_lp_simpan_detail_export_dan_reproduksi(): void
    {
        $user = $this->nutrisionis();
        $this->actingAs($user)->get(route('formulasi.create'))->assertOk()->assertSee('Workspace Formulasi');

        $fase = FaseProduksi::where('nama_fase', 'Laktasi')->first();
        $this->getJson(route('formulasi.data', $fase))->assertOk()->assertJsonPath('fase.basis', 'DM')->assertJsonStructure(['bahan' => [['id', 'nilai', 'bk']], 'kebutuhan']);

        $opt = $this->postJson(route('formulasi.optimasi'), $this->input())->assertOk()->assertJsonPath('status', 'optimal');
        $this->assertEqualsWithDelta(100, array_sum($opt->json('komposisi')), 1e-4);

        $res = $this->postJson(route('formulasi.store'), $this->input() + ['metode' => 'LP', 'nama' => 'Uji LP'])->assertOk();
        $f = Formulasi::findOrFail($res->json('id'));
        $this->assertSame('optimal', $f->status);
        $this->assertSame('LP', $f->metode);
        $this->assertNotEmpty($f->snapshot_data['bahan']);
        $this->assertEqualsWithDelta($f->biaya_per_kg * 500, $f->total_biaya, 0.05);
        $this->assertEqualsWithDelta($f->detail()->sum('total_biaya'), $f->total_biaya, 0.01);
        $this->assertGreaterThan(0, $f->detail()->count());

        $this->get(route('formulasi.show', $f))->assertOk()->assertSee($f->kode);

        // Ubah data master: snapshot tetap menjamin reproduktibilitas
        KomposisiNutrisiBahan::query()->update(['nilai' => 1]);
        BahanPakan::query()->update(['harga' => 1]);
        $this->post(route('formulasi.reproduksi', $f))->assertRedirect()->assertSessionHas('reproduksi', fn ($r) => $r['berhasil'] === true);

        $this->get(route('laporan.pdf', $f))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('laporan.excel', $f))->assertOk();
        $this->assertSame(2, $f->laporan()->count());
        $this->get(route('formulasi.model-lp', $f))->assertOk()->assertSee('min:', false);
    }

    public function test_simpan_trial_dan_bandingkan_dengan_lp(): void
    {
        $this->actingAs($this->nutrisionis());
        $in = $this->input();
        $komp = [];
        foreach ($in['bahan'] as $i => $b) {
            $komp[$b['id']] = $i === 0 ? 100 - 12.5 * (count($in['bahan']) - 1) : 12.5;
        }
        $trial = $this->postJson(route('formulasi.store'), $in + ['metode' => 'TRIAL', 'komposisi' => $komp])->assertOk();
        $lp = $this->postJson(route('formulasi.store'), $in + ['metode' => 'LP'])->assertOk();

        $this->get(route('perbandingan.lihat', ['ids' => [$lp->json('id'), $trial->json('id')]]))->assertOk()->assertSee('Termurah');
        $this->get(route('laporan.perbandingan.pdf', ['ids' => [$lp->json('id'), $trial->json('id')]]))->assertOk();
        $this->post(route('perbandingan.store'), ['nama' => 'LP vs Trial', 'ids' => [$lp->json('id'), $trial->json('id')]])->assertRedirect();
    }

    public function test_trial_dengan_total_bukan_100_ditolak(): void
    {
        $this->actingAs($this->nutrisionis());
        $in = $this->input();
        $this->postJson(route('formulasi.store'), $in + ['metode' => 'TRIAL', 'komposisi' => [$in['bahan'][0]['id'] => 50]])
            ->assertStatus(422)->assertJsonFragment(['message' => 'Total komposisi harus 100% sebelum disimpan (saat ini 50%).']);
    }

    public function test_override_kebutuhan_tercatat_di_snapshot(): void
    {
        $this->actingAs($this->nutrisionis());
        $res = $this->postJson(route('formulasi.store'), $this->input() + ['metode' => 'LP', 'kebutuhan' => ['PK' => ['min' => 16, 'max' => 18]]])->assertOk();
        $s = Formulasi::find($res->json('id'))->snapshot_data;
        $this->assertSame(16.0, (float) $s['kebutuhan']['PK']['min']);
        $this->assertTrue($s['kebutuhan']['PK']['diubah']);
        $this->assertGreaterThanOrEqual(16 - 1e-6, Formulasi::find($res->json('id'))->hasil['nutrisi']['PK']['nilai']);
    }

    public function test_pengguna_tidak_dapat_melihat_formulasi_milik_orang_lain(): void
    {
        $f = Formulasi::first();
        $lain = User::factory()->create();
        $lain->assignRole('nutrisionis');
        $this->actingAs($lain)->get(route('formulasi.show', $f))->assertForbidden();
        $this->actingAs($lain)->get(route('laporan.pdf', $f))->assertForbidden();
    }
}
