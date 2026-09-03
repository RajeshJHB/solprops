<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_lease_id')->constrained()->restrictOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('journal_type_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind');
            $table->string('utility_service')->nullable();
            $table->string('utility_billing')->nullable();
            $table->date('entry_date');
            $table->decimal('previous_reading', 12, 2)->nullable();
            $table->decimal('current_reading', 12, 2)->nullable();
            $table->decimal('consumption', 12, 2)->nullable();
            $table->decimal('calculated_amount', 12, 2)->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('note')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
