<?php

use App\Models\PropertyManager;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('max_active_lease_ids')->nullable()->default(1)->after('active_rental_portfolio_id');
        });

        User::query()
            ->whereNotNull('active_property_manager_id')
            ->each(function (User $user): void {
                $workspace = PropertyManager::query()->find($user->active_property_manager_id);

                if ($workspace === null) {
                    return;
                }

                $user->forceFill([
                    'max_active_lease_ids' => $workspace->max_properties,
                ])->save();
            });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('max_active_lease_ids');
        });
    }
};
