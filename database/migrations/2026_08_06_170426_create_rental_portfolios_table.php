<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rental_portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_manager_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('name');
        });

        Schema::create('rental_portfolio_unit_lease', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_lease_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['rental_portfolio_id', 'unit_lease_id'], 'rental_portfolio_lease_unique');
        });

        Schema::create('rental_portfolio_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rental_portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            $table->unique(['rental_portfolio_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_portfolio_user');
        Schema::dropIfExists('rental_portfolio_unit_lease');
        Schema::dropIfExists('rental_portfolios');
    }
};
