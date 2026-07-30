<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('email')->nullable()->after('primary_phone');
            $table->string('id_type')->nullable()->after('email');
            $table->string('id_number')->nullable()->after('id_type');
        });

        Schema::table('tenant_people', function (Blueprint $table) {
            $table->string('email')->nullable()->after('phone');
            $table->string('id_type')->nullable()->after('email');
            $table->string('id_number')->nullable()->after('id_type');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn(['email', 'id_type', 'id_number']);
        });

        Schema::table('tenant_people', function (Blueprint $table) {
            $table->dropColumn(['email', 'id_type', 'id_number']);
        });
    }
};
