<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->date('month_to_month_start_date')->nullable()->after('month_to_month');
        });

        // Preserve existing month-to-month tenancies that reused lease_start_date.
        DB::table('units')
            ->where('month_to_month', true)
            ->whereNotNull('lease_start_date')
            ->whereNull('month_to_month_start_date')
            ->update([
                'month_to_month_start_date' => DB::raw('lease_start_date'),
            ]);
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('month_to_month_start_date');
        });
    }
};
