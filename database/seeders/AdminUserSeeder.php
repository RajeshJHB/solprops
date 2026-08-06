<?php

namespace Database\Seeders;

use App\Enums\AppRole;
use App\Enums\LicenceTier;
use App\Models\PropertyManager;
use App\Models\Role;
use App\Models\User;
use App\Support\PortfolioAssigner;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $name = config('admin.name');
        $email = config('admin.email');
        $password = config('admin.password');
        $nickname = config('admin.portfolio_nickname');

        if (! filled($name) || ! filled($email) || ! filled($password) || ! filled($nickname)) {
            throw new RuntimeException(
                'Admin_Name, Admin_Email, Admin_Password, and Admin_P_ID must be set in the environment before seeding.'
            );
        }

        foreach (AppRole::cases() as $role) {
            Role::query()->firstOrCreate(
                ['number' => $role->value],
                ['name' => $role->label()]
            );
        }

        $user = User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ]
        );

        $roleManager = Role::query()->where('number', AppRole::RoleManager->value)->firstOrFail();
        $user->roles()->syncWithoutDetaching([$roleManager->id]);

        $tier = LicenceTier::default();

        $portfolio = PropertyManager::query()
            ->where('nickname', $nickname)
            ->first();

        if (! $portfolio) {
            $portfolio = PropertyManager::query()->create([
                'user_id' => $user->id,
                'display_name' => $name,
                'nickname' => $nickname,
                'licence_tier' => $tier,
                'max_properties' => $tier->maxActiveRentals(),
            ]);
        } else {
            $portfolio->forceFill([
                'user_id' => $portfolio->user_id ?: $user->id,
                'display_name' => $portfolio->display_name ?: $name,
                'licence_tier' => $portfolio->licence_tier ?? $tier,
                'max_properties' => $portfolio->max_properties ?? $tier->maxActiveRentals(),
            ])->save();
        }

        app(PortfolioAssigner::class)->assign($user, $portfolio);
    }
}
