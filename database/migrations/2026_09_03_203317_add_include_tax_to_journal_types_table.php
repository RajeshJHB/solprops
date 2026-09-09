<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_types', function (Blueprint $table) {
            $table->boolean('include_tax')->default(false)->after('calculation_factor');
        });
    }

    public function down(): void
    {
        Schema::table('journal_types', function (Blueprint $table) {
            $table->dropColumn('include_tax');
        });
    }
};
