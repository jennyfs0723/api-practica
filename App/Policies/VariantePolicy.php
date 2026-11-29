<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Variante;

class VariantePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Variante $variante): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Variante $variante): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Variante $variante): bool
    {
        return $user->isAdmin();
    }
}