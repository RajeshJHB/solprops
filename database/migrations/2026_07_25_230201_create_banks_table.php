<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('branch_code')->nullable();
            $table->string('swift_code')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['property_manager_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('banks');
    }
};
