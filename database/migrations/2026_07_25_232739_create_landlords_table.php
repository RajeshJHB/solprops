<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landlords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('unique_code');
            $table->string('company_name')->nullable();
            $table->string('first_name');
            $table->string('surname');
            $table->string('telephone')->nullable();
            $table->string('email')->nullable();
            $table->string('company_registration_number')->nullable();
            $table->string('vat_number')->nullable();
            $table->text('postal_address')->nullable();
            $table->text('physical_address')->nullable();
            $table->timestamps();

            $table->unique(['property_manager_id', 'unique_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landlords');
    }
};
