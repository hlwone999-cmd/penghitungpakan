<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FaseProduksi extends Model
{
    use Auditable;

    protected $table = 'fase_produksi';

    protected $fillable = ['ternak_id', 'nama_fase', 'basis', 'asumsi', 'deskripsi', 'urutan'];

    public function ternak(): BelongsTo
    {
        return $this->belongsTo(Ternak::class, 'ternak_id');
    }

    public function kebutuhan(): HasMany
    {
        return $this->hasMany(KebutuhanNutrisi::class, 'fase_id');
    }

    public function auditLabel(): string
    {
        return 'Fase "'.$this->nama_fase.'"';
    }
}
