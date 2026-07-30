<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('property_managers', function (Blueprint $table) {
            $table->string('nickname')->nullable()->after('display_name');
        });

        foreach (DB::table('property_managers')->orderBy('id')->get() as $portfolio) {
            $nickname = filled($portfolio->display_name)
                ? (string) $portfolio->display_name
                : 'Portfolio-'.$portfolio->id;

            $base = $nickname;
            $suffix = 1;

            while (
                DB::table('property_managers')
                    ->where('nickname', $nickname)
                    ->where('id', '!=', $portfolio->id)
                    ->exists()
            ) {
                $nickname = $base.'-'.$suffix;
                $suffix++;
            }

            DB::table('property_managers')
                ->where('id', $portfolio->id)
                ->update(['nickname' => $nickname]);
        }

        Schema::table('property_managers', function (Blueprint $table) {
            $table->string('nickname')->nullable(false)->change();
            $table->unique('nickname');
        });

        Schema::table('property_managers', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('property_managers', function (Blueprint $table) {
            $table->dropUnique(['user_id']);
        });

        Schema::table('property_managers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('active_property_manager_id')
                ->nullable()
                ->after('remember_token')
                ->constrained('property_managers')
                ->nullOnDelete();
        });

        foreach (DB::table('property_managers')->whereNotNull('user_id')->orderBy('id')->get() as $portfolio) {
            DB::table('users')
                ->where('id', $portfolio->user_id)
                ->whereNull('active_property_manager_id')
                ->update(['active_property_manager_id' => $portfolio->id]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('active_property_manager_id');
        });

        Schema::table('property_managers', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('property_managers', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->unique('user_id');
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->dropUnique(['nickname']);
            $table->dropColumn('nickname');
        });
    }
};
