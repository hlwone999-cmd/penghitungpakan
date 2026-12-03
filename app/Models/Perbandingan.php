<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Perbandingan extends Model
{
    use Auditable;

    protected $table = 'perbandingan';

    protected $fillable = ['user_id', 'nama', 'formulasi_ids', 'catatan'];

    protected $casts = ['formulasi_ids' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
