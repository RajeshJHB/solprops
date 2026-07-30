<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landlords', function (Blueprint $table) {
            $table->string('middle_name')->nullable()->after('first_name');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('middle_name')->nullable()->after('name');
        });

        Schema::table('tenant_people', function (Blueprint $table) {
            $table->string('middle_name')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('landlords', function (Blueprint $table) {
            $table->dropColumn('middle_name');
        });

        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('middle_name');
        });

        Schema::table('tenant_people', function (Blueprint $table) {
            $table->dropColumn('middle_name');
        });
    }
};
