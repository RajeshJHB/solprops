<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained()->nullOnDelete();
            $table->string('rental_id');
            $table->foreignId('landlord_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_bank_account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('rental_active')->default(false);
            $table->date('lease_start_date')->nullable();
            $table->date('lease_end_date')->nullable();
            $table->boolean('month_to_month')->default(false);
            $table->date('month_to_month_start_date')->nullable();
            $table->boolean('lease_deactivated')->default(false);
            $table->date('lease_deactivated_on')->nullable();
            $table->string('lease_end_reason')->nullable();
            $table->timestamps();

            $table->unique(['property_manager_id', 'rental_id']);
            $table->index(['property_manager_id', 'unit_id']);
        });

        $units = DB::table('units')
            ->whereNotNull('unit_custom_id')
            ->where('unit_custom_id', '!=', '')
            ->get();

        foreach ($units as $unit) {
            DB::table('unit_leases')->insert([
                'property_manager_id' => $unit->property_manager_id,
                'property_id' => $unit->property_id,
                'unit_id' => $unit->id,
                'rental_id' => $unit->unit_custom_id,
                'landlord_id' => $unit->landlord_id,
                'landlord_bank_account_id' => $unit->landlord_bank_account_id,
                'tenant_id' => $unit->tenant_id,
                'rental_active' => (bool) $unit->rental_active,
                'lease_start_date' => $unit->lease_start_date,
                'lease_end_date' => $unit->lease_end_date,
                'month_to_month' => (bool) $unit->month_to_month,
                'month_to_month_start_date' => $unit->month_to_month_start_date,
                'lease_deactivated' => (bool) $unit->lease_deactivated,
                'lease_deactivated_on' => $unit->lease_deactivated_on,
                'lease_end_reason' => $unit->lease_end_reason,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_leases');
    }
};
