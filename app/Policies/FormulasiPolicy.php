<?php

namespace App\Policies;

use App\Models\Formulasi;
use App\Models\User;

class FormulasiPolicy
{
    public function view(User $user, Formulasi $f): bool
    {
        return $user->can('lihat semua formulasi')
            || ($f->user_id === $user->id && $user->can('lihat riwayat formulasi'));
    }

    public function delete(User $user, Formulasi $f): bool
    {
        return $user->can('hapus formulasi') && ($f->user_id === $user->id || $user->can('lihat semua formulasi'));
    }

    public function export(User $user, Formulasi $f): bool
    {
        return $user->can('ekspor laporan') && $this->view($user, $f);
    }
}
