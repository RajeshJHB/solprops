<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenant_attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_attachments', 'note')) {
                $table->string('note')->nullable()->after('original_name');
            }
        });

        Schema::table('tenant_attachments', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_attachments', 'document_type')) {
                $table->dropColumn('document_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenant_attachments', function (Blueprint $table) {
            if (! Schema::hasColumn('tenant_attachments', 'document_type')) {
                $table->string('document_type')->default('other')->after('tenant_id');
            }
        });

        Schema::table('tenant_attachments', function (Blueprint $table) {
            if (Schema::hasColumn('tenant_attachments', 'note')) {
                $table->dropColumn('note');
            }
        });
    }
};
