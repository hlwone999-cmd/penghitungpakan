<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

/**
 * Mencatat setiap create/update/delete ke tabel audit_logs (R-12).
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(fn ($model) => AuditLog::catat('created', $model, 'Menambah '.$model->auditLabel(), null, $model->auditAttributes($model->getAttributes())));

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at']);
            if (empty($changes)) {
                return;
            }
            $old = array_intersect_key($model->getOriginal(), $changes);
            AuditLog::catat('updated', $model, 'Mengubah '.$model->auditLabel(), $model->auditAttributes($old), $model->auditAttributes($changes));
        });

        static::deleted(fn ($model) => AuditLog::catat('deleted', $model, 'Menghapus '.$model->auditLabel(), $model->auditAttributes($model->getOriginal()), null));
    }

    public function auditLabel(): string
    {
        $name = class_basename($this);
        $title = $this->nama ?? $this->nama_fase ?? $this->kode ?? $this->name ?? ('#'.$this->getKey());

        return "{$name} \"{$title}\"";
    }

    protected function auditAttributes(array $attrs): array
    {
        $hidden = array_merge($this->getHidden(), ['snapshot_data', 'hasil', 'created_at', 'updated_at']);

        return array_diff_key($attrs, array_flip($hidden));
    }
}
