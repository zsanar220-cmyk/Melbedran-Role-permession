<?php

namespace Melbedran\RolePermession\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;

class Role extends Model
{
    protected $fillable = ['name'];

    public function getTable(): string
    {
        return Config::get('role-permession.tables.roles', 'roles');
    }

    public static function createWithAbilities(Request|array $request): static
    {
        $data = $request instanceof Request ? $request->all() : $request;

        $role = static::query()->create([
            'name' => $data['name'],
        ]);

        foreach ($data['abilities'] ?? [] as $ability => $value) {
            if ($value !== 'inherit') {
                static::abilityModel()::query()->create([
                    'role_id' => $role->id,
                    'ability' => $ability,
                    'type' => $value,
                ]);
            }
        }

        return $role;
    }

    public function updateWithAbilities(Request|array $request): static
    {
        $data = $request instanceof Request ? $request->all() : $request;

        $this->update([
            'name' => $data['name'],
        ]);

        $this->abilities()->delete();

        foreach ($data['abilities'] ?? [] as $ability => $value) {
            if ($value !== 'inherit') {
                static::abilityModel()::query()->create([
                    'role_id' => $this->id,
                    'ability' => $ability,
                    'type' => $value,
                ]);
            }
        }

        return $this;
    }

    public function abilities(): HasMany
    {
        return $this->hasMany(static::abilityModel());
    }

    public function users()
    {
        $userModel = Config::get('auth.providers.users.model');

        return $this->morphedByMany(
            $userModel,
            Config::get('role-permession.morph', 'authorizable'),
            Config::get('role-permession.tables.role_user', 'role_user')
        );
    }

    /** @return class-string<RoleAbility> */
    protected static function abilityModel(): string
    {
        return Config::get('role-permession.models.role_ability', RoleAbility::class);
    }
}
