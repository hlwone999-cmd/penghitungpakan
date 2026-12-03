<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formulasi extends Model
{
    use Auditable;

    protected $table = 'formulasi';

    protected $fillable = ['kode', 'nama', 'user_id', 'ternak_id', 'fase_id', 'metode', 'tanggal', 'basis', 'total_berat', 'total_biaya',
        'biaya_per_kg', 'biaya_per_kg_bk', 'status', 'solver', 'snapshot_data', 'hasil', 'catatan', 'sumber_formulasi_id'];

    protected $casts = [
        'tanggal' => 'date',
        'snapshot_data' => 'array',
        'hasil' => 'array',
        'total_berat' => 'float',
        'total_biaya' => 'float',
        'biaya_per_kg' => 'float',
        'biaya_per_kg_bk' => 'float',
    ];

    public const METODE = ['LP' => 'Linear Programming', 'TRIAL' => 'Trial & Error'];

    public const STATUS = ['optimal' => 'Optimal', 'feasible' => 'Layak (feasible)', 'infeasible' => 'Tidak layak (infeasible)'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ternak(): BelongsTo
    {
        return $this->belongsTo(Ternak::class);
    }

    public function fase(): BelongsTo
    {
        return $this->belongsTo(FaseProduksi::class, 'fase_id');
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailFormulasi::class)->orderByDesc('persentase');
    }

    public function sumber(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sumber_formulasi_id');
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class);
    }

    public function metodeLabel(): string
    {
        return self::METODE[$this->metode] ?? $this->metode;
    }

    public function statusLabel(): string
    {
        return self::STATUS[$this->status] ?? $this->status;
    }

    public function auditLabel(): string
    {
        return 'Formulasi "'.$this->kode.'"';
    }
}
