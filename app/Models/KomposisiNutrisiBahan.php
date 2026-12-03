<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KomposisiNutrisiBahan extends Model
{
    protected $table = 'komposisi_nutrisi_bahan';

    protected $fillable = ['bahan_id', 'nutrisi_id', 'nilai', 'referensi_id', 'sumber_ref', 'terverifikasi'];

    protected $casts = ['nilai' => 'float', 'terverifikasi' => 'boolean'];

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(BahanPakan::class, 'bahan_id');
    }

    public function nutrisi(): BelongsTo
    {
        return $this->belongsTo(Nutrisi::class, 'nutrisi_id');
    }

    public function referensi(): BelongsTo
    {
        return $this->belongsTo(Referensi::class, 'referensi_id');
    }
}
