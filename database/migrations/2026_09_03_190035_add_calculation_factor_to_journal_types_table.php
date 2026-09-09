<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_types', function (Blueprint $table) {
            $table->decimal('calculation_factor', 12, 6)->default(1)->after('is_default');
        });
    }

    public function down(): void
    {
        Schema::table('journal_types', function (Blueprint $table) {
            $table->dropColumn('calculation_factor');
        });
    }
};
