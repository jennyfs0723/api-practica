<?php

namespace App\Policies;

use App\Models\Prenda;
use App\Models\User;

class PrendaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Prenda $prenda): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Prenda $prenda): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Prenda $prenda): bool
    {
        return $user->isAdmin();
    }
}