<?php

namespace Melbedran\RolePermession\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Gate;

class AbilityManager
{
    /**
     * @return array<string, string>
     */
    public function catalog(): array
    {
        return Config::get('role-permession.abilities', []);
    }

    /**
     * @return list<string>
     */
    public function codes(): array
    {
        return array_keys($this->catalog());
    }

    public function userAllows(?Authenticatable $user, string $ability): bool
    {
        if (! $user) {
            return false;
        }

        if (method_exists($user, 'isRolePermessionSuperAdmin') && $user->isRolePermessionSuperAdmin()) {
            return true;
        }

        $column = Config::get('role-permession.super_admin_column');
        if ($column && data_get($user, $column)) {
            return true;
        }

        if (method_exists($user, 'hasAbility')) {
            return (bool) $user->hasAbility($ability);
        }

        return Gate::forUser($user)->allows($ability);
    }

    /**
     * @return list<string>
     */
    public function resolveForUser(?Authenticatable $user): array
    {
        if (! $user) {
            return [];
        }

        if (method_exists($user, 'allowedAbilities')) {
            return $user->allowedAbilities();
        }

        $codes = $this->codes();
        $column = Config::get('role-permession.super_admin_column');

        if ($column && data_get($user, $column)) {
            return $codes;
        }

        return array_values(array_filter(
            $codes,
            fn (string $code) => $this->userAllows($user, $code)
        ));
    }

    /**
     * @param  callable|null  $userMapper
     * @return array{user: mixed, abilities: list<string>}
     */
    public function inertiaAuth(Request $request, ?callable $userMapper = null): array
    {
        $user = $request->user();

        return [
            'user' => $user
                ? ($userMapper ? $userMapper($user) : $user)
                : null,
            'abilities' => $this->resolveForUser($user),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    public function filterNav(array $items, ?Authenticatable $user): array
    {
        if (! $user) {
            return [];
        }

        return collect($items)->filter(function (array $item) use ($user) {
            if (! isset($item['ability'])) {
                return true;
            }

            return Gate::forUser($user)->any(Arr::wrap($item['ability']));
        })->map(function (array $item) use ($user) {
            if (isset($item['children']) && is_array($item['children'])) {
                $item['children'] = $this->filterNav($item['children'], $user);
            }

            return $item;
        })->values()->all();
    }

    public function registerGates(): void
    {
        $column = Config::get('role-permession.super_admin_column');

        Gate::before(function ($user, $ability) use ($column) {
            if ($column && $user && data_get($user, $column)) {
                return true;
            }

            return null;
        });

        foreach ($this->catalog() as $code => $label) {
            Gate::define($code, function ($user) use ($code) {
                if (! $user || ! method_exists($user, 'hasAbility')) {
                    return false;
                }

                return $user->hasAbility($code);
            });
        }
    }
}
