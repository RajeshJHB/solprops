<?php

namespace App\Services;

use App\Enums\AppRole;
use App\Enums\LicenceTier;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\User;
use App\Support\PortfolioAssigner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PropertyManagerProvisioner
{
    public function __construct(
        private PortfolioAssigner $portfolioAssigner,
    ) {}

    public function provisionForNewUser(
        User $user,
        ?string $nickname = null,
        bool $withLandlordRole = false,
    ): PropertyManager {
        return DB::transaction(function () use ($user, $nickname, $withLandlordRole): PropertyManager {
            $this->attachRole($user, AppRole::PropertyManager);

            if ($withLandlordRole) {
                $this->attachRole($user, AppRole::Landlord);
            }

            if ($user->active_property_manager_id) {
                $existing = PropertyManager::query()->find($user->active_property_manager_id);

                if ($existing) {
                    return $existing;
                }
            }

            $tier = LicenceTier::default();
            $resolvedNickname = $this->uniqueNickname(
                $nickname ?: $this->defaultNickname($user)
            );

            $portfolio = PropertyManager::query()->create([
                'user_id' => $user->id,
                'display_name' => $user->name,
                'nickname' => $resolvedNickname,
                'licence_tier' => $tier,
                'max_properties' => $tier->maxActiveRentals(),
            ]);

            $this->portfolioAssigner->assign($user, $portfolio);

            $user->forceFill([
                'max_active_lease_ids' => $tier->maxActiveRentals(),
            ])->save();

            $user->unsetRelation('propertyManager');

            return $portfolio;
        });
    }

    private function attachRole(User $user, AppRole $role): void
    {
        $roleModel = Role::query()->firstOrCreate(
            ['number' => $role->value],
            ['name' => $role->label()]
        );

        $user->roles()->syncWithoutDetaching([$roleModel->id]);
        $user->unsetRelation('roles');
    }

    private function defaultNickname(User $user): string
    {
        $base = trim($user->name);

        if ($base === '') {
            $base = 'Portfolio';
        }

        return Str::limit($base, 80, '');
    }

    private function uniqueNickname(string $nickname): string
    {
        $base = trim($nickname);

        if ($base === '') {
            $base = 'Portfolio';
        }

        $candidate = $base;
        $suffix = 1;

        while (PropertyManager::query()->where('nickname', $candidate)->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }
}
