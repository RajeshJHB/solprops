<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['landlord_id']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->unsignedBigInteger('landlord_id')->nullable()->change();
            $table->foreign('landlord_id')
                ->references('id')
                ->on('landlords')
                ->nullOnDelete();
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropForeign(['landlord_id']);
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->unsignedBigInteger('landlord_id')->nullable()->change();
            $table->foreign('landlord_id')
                ->references('id')
                ->on('landlords')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['landlord_id']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->unsignedBigInteger('landlord_id')->nullable(false)->change();
            $table->foreign('landlord_id')
                ->references('id')
                ->on('landlords')
                ->cascadeOnDelete();
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropForeign(['landlord_id']);
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->unsignedBigInteger('landlord_id')->nullable(false)->change();
            $table->foreign('landlord_id')
                ->references('id')
                ->on('landlords')
                ->cascadeOnDelete();
        });
    }
};
