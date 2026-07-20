<?php

namespace Melbedran\RolePermession\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Config;

class RoleAbility extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'role_id',
        'ability',
        'type',
    ];

    public function getTable(): string
    {
        return Config::get('role-permession.tables.role_abilities', 'role_abilities');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(
            Config::get('role-permession.models.role', Role::class)
        );
    }
}
