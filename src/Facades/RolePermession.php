<?php

namespace Melbedran\RolePermession\Facades;

use Illuminate\Support\Facades\Facade;
use Melbedran\RolePermession\Support\AbilityManager;

/**
 * @method static array catalog()
 * @method static array codes()
 * @method static bool userAllows(?\Illuminate\Contracts\Auth\Authenticatable $user, string $ability)
 * @method static array resolveForUser(?\Illuminate\Contracts\Auth\Authenticatable $user)
 * @method static array inertiaAuth(\Illuminate\Http\Request $request, ?callable $userMapper = null)
 * @method static array filterNav(array $items, ?\Illuminate\Contracts\Auth\Authenticatable $user)
 * @method static void registerGates()
 *
 * @see AbilityManager
 */
class RolePermession extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return AbilityManager::class;
    }
}
