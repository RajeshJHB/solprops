<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_leases', function (Blueprint $table) {
            $table->foreignId('utility_profile_id')
                ->nullable()
                ->after('tenant_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('utility_profile_id');
        });
    }
};
