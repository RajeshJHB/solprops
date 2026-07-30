<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tenants')->where('title', 'Other')->update(['title' => null]);
        DB::table('landlords')->where('title', 'Other')->update(['title' => null]);

        Schema::table('tenants', function (Blueprint $table) {
            $table->string('primary_phone')->nullable()->after('tax_number');
            $table->dropColumn(['other_occupants', 'contact_numbers']);
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->json('other_occupants')->nullable();
            $table->json('contact_numbers')->nullable();
            $table->dropColumn('primary_phone');
        });
    }
};
