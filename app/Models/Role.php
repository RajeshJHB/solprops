<?php

namespace App\Models;

use App\Enums\AppRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Role extends Model
{
    protected $fillable = [
        'number',
        'name',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
        ];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_role');
    }

    public function getRoleKeyAttribute(): string
    {
        return "Role_{$this->number}";
    }

    public function isProtected(): bool
    {
        return AppRole::tryFrom((int) $this->number) !== null;
    }

    public static function ensureSystemRoles(): void
    {
        foreach (AppRole::cases() as $role) {
            static::query()->firstOrCreate(
                ['number' => $role->value],
                ['name' => $role->label()]
            );
        }
    }

    public static function nextCustomNumber(): int
    {
        return max((int) static::query()->max('number'), 4) + 1;
    }
}
