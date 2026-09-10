<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('managers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('address')->nullable();
            $table->string('telephone')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['property_manager_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('managers');
    }
};
