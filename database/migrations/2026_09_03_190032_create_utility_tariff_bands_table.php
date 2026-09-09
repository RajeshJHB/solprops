<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('utility_tariff_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_type_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->decimal('units', 12, 4)->nullable();
            $table->decimal('cost_per_unit', 12, 6)->default(0);
            $table->decimal('factor', 12, 6)->default(1);
            $table->timestamps();

            $table->index(['journal_type_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('utility_tariff_bands');
    }
};
