<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            if (! Schema::hasColumn('roles', 'module_matrix')) {
                $table->json('module_matrix')->nullable()->after('description');
            }
            if (! Schema::hasColumn('roles', 'redirect_url')) {
                $table->string('redirect_url', 255)->nullable()->after('module_matrix');
            }
            if (! Schema::hasColumn('roles', 'status')) {
                $table->string('status', 20)->default('active')->after('redirect_url');
            }
            if (! Schema::hasColumn('roles', 'created_by')) {
                $table->string('created_by', 80)->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            foreach (['module_matrix', 'redirect_url', 'status', 'created_by'] as $col) {
                if (Schema::hasColumn('roles', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
