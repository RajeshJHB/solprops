<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->string('building_name');
            $table->string('building_nick_name');
            $table->text('building_address')->nullable();
            $table->string('unit_configuration')->default('multiple'); // single | multiple
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['property_manager_id', 'building_nick_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
