<?php

namespace App\Policies;

use App\Models\DinasLuar;
use App\Models\User;

class DinasLuarPolicy
{
    public function view(User $user, DinasLuar $dinasLuar): bool
    {
        return $dinasLuar->isInvolved($user);
    }

    public function update(User $user, DinasLuar $dinasLuar): bool
    {
        return $dinasLuar->pic_user_id === $user->id && ! in_array($dinasLuar->status, ['selesai', 'dibatalkan'], true);
    }

    public function delete(User $user, DinasLuar $dinasLuar): bool
    {
        return $dinasLuar->pic_user_id === $user->id
            && in_array($dinasLuar->status, ['draft', 'menunggu_nomor_surat'], true)
            && ! $dinasLuar->kartuKendaliSpj()->exists();
    }
}
