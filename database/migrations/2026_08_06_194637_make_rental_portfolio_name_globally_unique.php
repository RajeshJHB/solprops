<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $indexes = collect(Schema::getIndexes('rental_portfolios'));
        $hasCompositeUnique = $indexes->contains(
            fn (array $index): bool => $index['name'] === 'rental_portfolios_property_manager_id_name_unique'
        );
        $hasNameUnique = $indexes->contains(
            fn (array $index): bool => $index['unique'] === true && $index['columns'] === ['name']
        );

        if (! $hasCompositeUnique) {
            if (! $hasNameUnique) {
                Schema::table('rental_portfolios', function (Blueprint $table) {
                    $table->unique('name');
                });
            }

            return;
        }

        Schema::table('rental_portfolios', function (Blueprint $table) {
            $table->dropForeign(['property_manager_id']);
        });

        Schema::table('rental_portfolios', function (Blueprint $table) {
            $table->dropUnique(['property_manager_id', 'name']);

            if (! Schema::hasColumn('rental_portfolios', 'name')) {
                return;
            }
        });

        if (! $hasNameUnique) {
            Schema::table('rental_portfolios', function (Blueprint $table) {
                $table->unique('name');
            });
        }

        Schema::table('rental_portfolios', function (Blueprint $table) {
            $table->foreign('property_manager_id')
                ->references('id')
                ->on('property_managers')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        $indexes = collect(Schema::getIndexes('rental_portfolios'));
        $hasNameUnique = $indexes->contains(
            fn (array $index): bool => $index['unique'] === true && $index['columns'] === ['name']
        );

        if (! $hasNameUnique) {
            return;
        }

        Schema::table('rental_portfolios', function (Blueprint $table) {
            $table->dropForeign(['property_manager_id']);
        });

        Schema::table('rental_portfolios', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->unique(['property_manager_id', 'name']);
            $table->foreign('property_manager_id')
                ->references('id')
                ->on('property_managers')
                ->cascadeOnDelete();
        });
    }
};
