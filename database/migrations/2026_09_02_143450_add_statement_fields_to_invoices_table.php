<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->date('invoice_month')->nullable()->after('invoice_date');
            $table->decimal('opening_balance', 12, 2)->default(0)->after('amount');
            $table->decimal('deposit_required', 12, 2)->default(0)->after('opening_balance');
            $table->decimal('deposit_paid', 12, 2)->default(0)->after('deposit_required');
            $table->decimal('calculated_util', 12, 2)->default(0)->after('deposit_paid');
            $table->decimal('charged_util', 12, 2)->default(0)->after('calculated_util');
            $table->json('header_snapshot')->nullable()->after('unit_name');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn([
                'invoice_month',
                'opening_balance',
                'deposit_required',
                'deposit_paid',
                'calculated_util',
                'charged_util',
                'header_snapshot',
            ]);
        });
    }
};
