<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_lease_default_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_lease_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->foreignId('journal_type_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['unit_lease_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_lease_default_lines');
    }
};
