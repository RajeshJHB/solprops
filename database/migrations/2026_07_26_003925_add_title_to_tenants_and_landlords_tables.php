<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('title')->nullable()->after('user_id');
        });

        Schema::table('landlords', function (Blueprint $table) {
            $table->string('title')->nullable()->after('unique_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('title');
        });

        Schema::table('landlords', function (Blueprint $table) {
            $table->dropColumn('title');
        });
    }
};
