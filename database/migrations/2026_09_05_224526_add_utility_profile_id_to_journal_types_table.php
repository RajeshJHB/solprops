<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_types', function (Blueprint $table) {
            $table->index('property_manager_id', 'journal_types_property_manager_id_fk');
        });

        Schema::table('journal_types', function (Blueprint $table) {
            $table->dropUnique(['property_manager_id', 'kind', 'slug']);
            $table->foreignId('utility_profile_id')
                ->nullable()
                ->after('property_manager_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->unique(
                ['property_manager_id', 'kind', 'slug', 'utility_profile_id'],
                'journal_types_kind_slug_profile_unique',
            );
        });
    }

    public function down(): void
    {
        Schema::table('journal_types', function (Blueprint $table) {
            $table->dropUnique('journal_types_kind_slug_profile_unique');
            $table->dropConstrainedForeignId('utility_profile_id');
            $table->unique(['property_manager_id', 'kind', 'slug']);
        });

        Schema::table('journal_types', function (Blueprint $table) {
            $table->dropIndex('journal_types_property_manager_id_fk');
        });
    }
};
