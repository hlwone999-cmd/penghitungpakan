<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Laporan extends Model
{
    protected $table = 'laporan';

    protected $fillable = ['user_id', 'formulasi_id', 'perbandingan_id', 'tipe', 'path_file'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function formulasi(): BelongsTo
    {
        return $this->belongsTo(Formulasi::class);
    }
}
