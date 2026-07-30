<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('landlord_id')->constrained('landlords')->cascadeOnDelete();
            $table->foreignId('landlord_bank_account_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unit_custom_id');
            $table->boolean('rental_active')->default(false);
            $table->string('unit_address')->nullable();
            $table->string('unit_size')->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->boolean('lounge')->default(false);
            $table->boolean('dining')->default(false);
            $table->boolean('kitchen')->default(false);
            $table->boolean('open_plan')->default(false);
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('parking_covered')->default(0);
            $table->unsignedTinyInteger('parking_open')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['property_manager_id', 'unit_custom_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('units');
    }
};
