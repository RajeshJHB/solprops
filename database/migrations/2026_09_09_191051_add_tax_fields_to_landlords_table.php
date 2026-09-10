<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landlords', function (Blueprint $table) {
            $table->boolean('charge_tax')->default(false)->after('vat_number');
            $table->string('tax_type')->nullable()->after('charge_tax');
            $table->decimal('tax_percentage', 5, 2)->nullable()->after('tax_type');
            $table->string('tax_inclusion')->nullable()->after('tax_percentage');
        });
    }

    public function down(): void
    {
        Schema::table('landlords', function (Blueprint $table) {
            $table->dropColumn(['charge_tax', 'tax_type', 'tax_percentage', 'tax_inclusion']);
        });
    }
};
