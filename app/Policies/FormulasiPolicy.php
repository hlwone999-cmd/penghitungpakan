<?php

namespace App\Policies;

use App\Models\Formulasi;
use App\Models\User;

class FormulasiPolicy
{
    public function view(User $user, Formulasi $f): bool
    {
        return $f->user_id === $user->id || $user->can('formulasi.lihat-semua');
    }

    public function delete(User $user, Formulasi $f): bool
    {
        return $user->can('formulasi.hapus') && ($f->user_id === $user->id || $user->can('formulasi.lihat-semua'));
    }

    public function export(User $user, Formulasi $f): bool
    {
        return $user->can('laporan.export') && $this->view($user, $f);
    }
}
