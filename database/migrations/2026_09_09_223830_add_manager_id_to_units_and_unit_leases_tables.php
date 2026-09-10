<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->foreignId('manager_id')
                ->nullable()
                ->after('landlord_id')
                ->constrained('managers')
                ->nullOnDelete();
        });

        Schema::table('unit_leases', function (Blueprint $table) {
            $table->foreignId('manager_id')
                ->nullable()
                ->after('landlord_id')
                ->constrained('managers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('unit_leases', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
        });

        Schema::table('units', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manager_id');
        });
    }
};
