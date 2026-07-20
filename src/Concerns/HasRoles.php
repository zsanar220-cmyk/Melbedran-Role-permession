<?php

namespace Melbedran\RolePermession\Concerns;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\Config;

trait HasRoles
{
    public function roles(): MorphToMany
    {
        return $this->morphToMany(
            Config::get('role-permession.models.role'),
            Config::get('role-permession.morph', 'authorizable'),
            Config::get('role-permession.tables.role_user', 'role_user')
        );
    }

    public function hasAbility(string $ability): bool
    {
        if ($this->isRolePermessionSuperAdmin()) {
            return true;
        }

        return $this->roles()->whereHas('abilities', function ($query) use ($ability) {
            $query->where('ability', '=', $ability)
                ->where('type', '=', 'allow');
        })->exists();
    }

    public function hasAnyAbility(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if ($this->hasAbility($ability)) {
                return true;
            }
        }

        return false;
    }

    public function hasAllAbilities(array $abilities): bool
    {
        foreach ($abilities as $ability) {
            if (! $this->hasAbility($ability)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<string>
     */
    public function allowedAbilities(): array
    {
        $catalog = array_keys(Config::get('role-permession.abilities', []));

        if ($this->isRolePermessionSuperAdmin()) {
            return $catalog;
        }

        return array_values(array_filter(
            $catalog,
            fn (string $code) => $this->hasAbility($code)
        ));
    }

    public function isRolePermessionSuperAdmin(): bool
    {
        $column = Config::get('role-permession.super_admin_column');

        if (! $column) {
            return false;
        }

        return (bool) data_get($this, $column);
    }
}
