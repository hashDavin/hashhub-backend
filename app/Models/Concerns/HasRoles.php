<?php

namespace App\Models\Concerns;

trait HasRoles
{
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role->value, $roles, true);
    }
}
