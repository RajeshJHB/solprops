<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->boolean('for_business')->default(false)->after('tenant_id');
            $table->string('business_name')->nullable()->after('for_business');
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->boolean('for_business')->default(false)->after('tenant_id');
            $table->string('business_name')->nullable()->after('for_business');
        });
    }

    public function down(): void
    {
        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropColumn(['for_business', 'business_name']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn(['for_business', 'business_name']);
        });
    }
};
