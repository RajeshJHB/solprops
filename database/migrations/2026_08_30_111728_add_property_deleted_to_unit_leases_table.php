<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropForeign(['property_id']);
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->unsignedBigInteger('property_id')->nullable()->change();
            $table->foreign('property_id')
                ->references('id')
                ->on('properties')
                ->nullOnDelete();
            $table->boolean('property_deleted')->default(false)->after('lease_end_reason');
            $table->string('archived_property_nick_name')->nullable()->after('property_deleted');
            $table->string('archived_property_name')->nullable()->after('archived_property_nick_name');
            $table->string('archived_unit_name')->nullable()->after('archived_property_name');
            $table->string('archived_unit_address')->nullable()->after('archived_unit_name');
        });
    }

    public function down(): void
    {
        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropForeign(['property_id']);
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropColumn([
                'property_deleted',
                'archived_property_nick_name',
                'archived_property_name',
                'archived_unit_name',
                'archived_unit_address',
            ]);
            $table->unsignedBigInteger('property_id')->nullable(false)->change();
            $table->foreign('property_id')
                ->references('id')
                ->on('properties')
                ->cascadeOnDelete();
        });
    }
};
