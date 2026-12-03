<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'aksi', 'model_type', 'model_id', 'deskripsi', 'nilai_lama', 'nilai_baru', 'ip_address'];

    protected $casts = ['nilai_lama' => 'array', 'nilai_baru' => 'array'];

    public static function catat(string $aksi, ?Model $model, string $deskripsi, ?array $lama = null, ?array $baru = null): self
    {
        return static::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'model_type' => $model ? class_basename($model) : null,
            'model_id' => $model?->getKey(),
            'deskripsi' => mb_substr($deskripsi, 0, 250),
            'nilai_lama' => $lama,
            'nilai_baru' => $baru,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
