<?php

namespace App\Policies;

use App\Models\KartuKendaliSpj;
use App\Models\User;

class KartuKendaliSpjPolicy
{
    public function view(User $user, KartuKendaliSpj $spj): bool
    {
        if ($spj->pic_user_id === $user->id) {
            return true;
        }
        return (bool) $spj->dinasLuar?->personelLinks()->where('user_id', $user->id)->exists();
    }

    public function update(User $user, KartuKendaliSpj $spj): bool
    {
        if ($spj->status === 'selesai_tu') {
            return false;
        }
        return $this->view($user, $spj);
    }
}
