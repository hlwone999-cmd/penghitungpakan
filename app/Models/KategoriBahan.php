<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriBahan extends Model
{
    protected $table = 'kategori_bahan';

    protected $fillable = ['kode', 'nama', 'deskripsi'];

    public function bahan(): HasMany
    {
        return $this->hasMany(BahanPakan::class, 'kategori_id');
    }
}
