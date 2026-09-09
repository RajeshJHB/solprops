<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->text('main_address')->nullable()->after('unit_name');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['property_id']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->unsignedBigInteger('property_id')->nullable()->change();
            $table->foreign('property_id')
                ->references('id')
                ->on('properties')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropForeign(['property_id']);
        });

        Schema::table('units', function (Blueprint $table) {
            $table->unsignedBigInteger('property_id')->nullable(false)->change();
            $table->foreign('property_id')
                ->references('id')
                ->on('properties')
                ->cascadeOnDelete();
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('main_address');
        });
    }
};
