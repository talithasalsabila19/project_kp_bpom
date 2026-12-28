<?php

namespace App\Policies;

use App\Models\RencanaKerja;
use App\Models\User;

class RencanaKerjaPolicy
{
    public function view(User $user, RencanaKerja $rencanaKerja): bool
    {
        return $rencanaKerja->user_id === $user->id;
    }

    public function update(User $user, RencanaKerja $rencanaKerja): bool
    {
        return $rencanaKerja->canBeEditedBy($user);
    }

    public function delete(User $user, RencanaKerja $rencanaKerja): bool
    {
        return $rencanaKerja->canBeDeletedBy($user);
    }
}
