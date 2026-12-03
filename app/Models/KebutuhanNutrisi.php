<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KebutuhanNutrisi extends Model
{
    protected $table = 'kebutuhan_nutrisi';

    protected $fillable = ['ternak_id', 'fase_id', 'nutrisi_id', 'min_nilai', 'max_nilai', 'referensi_id', 'sumber', 'terverifikasi'];

    protected $casts = ['min_nilai' => 'float', 'max_nilai' => 'float', 'terverifikasi' => 'boolean'];

    public function nutrisi(): BelongsTo
    {
        return $this->belongsTo(Nutrisi::class, 'nutrisi_id');
    }

    public function fase(): BelongsTo
    {
        return $this->belongsTo(FaseProduksi::class, 'fase_id');
    }

    public function referensi(): BelongsTo
    {
        return $this->belongsTo(Referensi::class, 'referensi_id');
    }
}
