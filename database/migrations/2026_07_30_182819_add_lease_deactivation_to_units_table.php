<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->boolean('lease_deactivated')->default(false)->after('month_to_month');
            $table->date('lease_deactivated_on')->nullable()->after('lease_deactivated');
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['lease_deactivated', 'lease_deactivated_on']);
        });
    }
};
