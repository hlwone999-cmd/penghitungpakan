<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Nutrisi extends Model
{
    use Auditable;

    protected $table = 'nutrisi';

    protected $fillable = ['kode', 'nama', 'satuan', 'berlaku_untuk', 'kelompok', 'urutan', 'keterangan'];

    public const BERLAKU = ['semua' => 'Semua ternak', 'ruminansia' => 'Ruminansia', 'non_ruminansia' => 'Non-ruminansia'];

    /** Kode nutrisi bahan kering (selalu dinyatakan pada basis as-fed). */
    public const KODE_BK = 'BK';

    public function komposisi(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(KomposisiNutrisiBahan::class, 'nutrisi_id');
    }

    public function scopeUrut(Builder $q): Builder
    {
        return $q->orderBy('urutan')->orderBy('id');
    }

    public function scopeUntukJenis(Builder $q, string $jenis): Builder
    {
        return $q->whereIn('berlaku_untuk', ['semua', $jenis]);
    }

    public function berlakuUntuk(string $jenisTernak): bool
    {
        return $this->berlaku_untuk === 'semua' || $this->berlaku_untuk === $jenisTernak;
    }

    public function label(): string
    {
        return "{$this->nama} ({$this->satuan})";
    }
}
