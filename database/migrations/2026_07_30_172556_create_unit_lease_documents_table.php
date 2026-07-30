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
        Schema::create('unit_lease_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        if (Schema::hasColumn('units', 'lease_document_path')) {
            $legacy = DB::table('units')
                ->whereNotNull('lease_document_path')
                ->where('lease_document_path', '!=', '')
                ->get(['id', 'lease_document_path', 'lease_document_original_name', 'created_at', 'updated_at']);

            foreach ($legacy as $unit) {
                DB::table('unit_lease_documents')->insert([
                    'unit_id' => $unit->id,
                    'original_name' => $unit->lease_document_original_name ?: basename($unit->lease_document_path),
                    'path' => $unit->lease_document_path,
                    'mime_type' => null,
                    'size' => 0,
                    'created_at' => $unit->created_at ?? now(),
                    'updated_at' => $unit->updated_at ?? now(),
                ]);
            }

            Schema::table('units', function (Blueprint $table) {
                $table->dropColumn(['lease_document_path', 'lease_document_original_name']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('units', function (Blueprint $table) {
            $table->string('lease_document_path')->nullable()->after('month_to_month');
            $table->string('lease_document_original_name')->nullable()->after('lease_document_path');
        });

        Schema::dropIfExists('unit_lease_documents');
    }
};
