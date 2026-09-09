<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $workspaceIds = DB::table('journal_types')
            ->where('kind', 'utility')
            ->distinct()
            ->pluck('property_manager_id');

        foreach ($workspaceIds as $workspaceId) {
            $profileId = DB::table('utility_profiles')->insertGetId([
                'property_manager_id' => $workspaceId,
                'name' => 'Default',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('journal_types')
                ->where('property_manager_id', $workspaceId)
                ->where('kind', 'utility')
                ->whereNull('utility_profile_id')
                ->update(['utility_profile_id' => $profileId]);

            DB::table('unit_leases')
                ->where('property_manager_id', $workspaceId)
                ->whereNull('utility_profile_id')
                ->update(['utility_profile_id' => $profileId]);
        }
    }

    public function down(): void
    {
        DB::table('unit_leases')
            ->whereIn('utility_profile_id', function ($query): void {
                $query->select('id')
                    ->from('utility_profiles')
                    ->where('name', 'Default');
            })
            ->update(['utility_profile_id' => null]);

        DB::table('journal_types')
            ->whereIn('utility_profile_id', function ($query): void {
                $query->select('id')
                    ->from('utility_profiles')
                    ->where('name', 'Default');
            })
            ->update(['utility_profile_id' => null]);

        DB::table('utility_profiles')->where('name', 'Default')->delete();
    }
};
