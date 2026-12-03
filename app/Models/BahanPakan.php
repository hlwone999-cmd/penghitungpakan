<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BahanPakan extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'bahan_pakan';

    protected $fillable = ['kode', 'nama', 'nama_latin', 'kategori_id', 'referensi_id', 'sumber', 'tahun', 'satuan_default',
        'basis', 'peruntukan', 'harga', 'maks_saran', 'deskripsi', 'terverifikasi', 'diverifikasi_oleh', 'diverifikasi_pada', 'created_by'];

    protected $casts = ['terverifikasi' => 'boolean', 'diverifikasi_pada' => 'datetime', 'harga' => 'float', 'maks_saran' => 'float'];

    public const PERUNTUKAN = ['semua' => 'Semua ternak', 'ruminansia' => 'Khusus ruminansia', 'non_ruminansia' => 'Khusus non-ruminansia'];

    public const BASIS = ['DM' => 'Bahan Kering (Dry Matter)', 'AF' => 'As-Fed (segar/apa adanya)'];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriBahan::class, 'kategori_id');
    }

    public function referensi(): BelongsTo
    {
        return $this->belongsTo(Referensi::class, 'referensi_id');
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }

    public function komposisi(): HasMany
    {
        return $this->hasMany(KomposisiNutrisiBahan::class, 'bahan_id');
    }

    public function scopeUntukJenis(Builder $q, string $jenis): Builder
    {
        return $q->whereIn('peruntukan', ['semua', $jenis]);
    }

    /** Nilai nutrisi per kode, pada basis penyimpanan bahan. Nutrisi tanpa data tidak dimuat (bukan nol). */
    public function nilaiNutrisi(): array
    {
        $this->loadMissing('komposisi.nutrisi');
        $out = [];
        foreach ($this->komposisi as $k) {
            $out[$k->nutrisi->kode] = (float) $k->nilai;
        }

        return $out;
    }

    public function bk(): ?float
    {
        return $this->nilaiNutrisi()[Nutrisi::KODE_BK] ?? null;
    }

    /** Persentase nilai nutrisi yang sudah terverifikasi. */
    public function statusData(): string
    {
        if ($this->terverifikasi) {
            return 'terverifikasi';
        }

        return 'belum';
    }
}
