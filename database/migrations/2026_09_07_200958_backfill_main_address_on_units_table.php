<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('units')
            ->orderBy('id')
            ->get()
            ->each(function (object $unit): void {
                if (filled($unit->main_address) || ! $unit->property_id) {
                    return;
                }

                $address = DB::table('properties')
                    ->where('id', $unit->property_id)
                    ->value('building_address');

                if (! filled($address)) {
                    return;
                }

                DB::table('units')
                    ->where('id', $unit->id)
                    ->update(['main_address' => $address]);
            });
    }

    public function down(): void
    {
        // Forward-fix backfill; rolling back would wipe user-entered standalone addresses.
    }
};
