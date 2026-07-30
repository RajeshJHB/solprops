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
        Schema::table('units', function (Blueprint $table) {
            $table->date('lease_start_date')->nullable()->after('rental_active');
            $table->date('lease_end_date')->nullable()->after('lease_start_date');
            $table->boolean('month_to_month')->default(false)->after('lease_end_date');
            $table->string('lease_document_path')->nullable()->after('month_to_month');
            $table->string('lease_document_original_name')->nullable()->after('lease_document_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn([
                'lease_start_date',
                'lease_end_date',
                'month_to_month',
                'lease_document_path',
                'lease_document_original_name',
            ]);
        });
    }
};
