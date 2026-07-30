<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_managers', function (Blueprint $table) {
            $table->unsignedInteger('rental_id_sequence')->default(0)->after('max_properties');
        });

        $portfolios = DB::table('property_managers')->select('id')->get();

        foreach ($portfolios as $portfolio) {
            $ids = DB::table('units')
                ->where('property_manager_id', $portfolio->id)
                ->whereNotNull('unit_custom_id')
                ->pluck('unit_custom_id');

            $max = $ids
                ->map(fn ($id): int => ctype_digit((string) $id) ? (int) $id : 0)
                ->max() ?? 0;

            DB::table('property_managers')
                ->where('id', $portfolio->id)
                ->update(['rental_id_sequence' => (int) $max]);
        }
    }

    public function down(): void
    {
        Schema::table('property_managers', function (Blueprint $table) {
            $table->dropColumn('rental_id_sequence');
        });
    }
};
