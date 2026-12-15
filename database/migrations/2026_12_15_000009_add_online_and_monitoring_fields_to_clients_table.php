<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            if (! Schema::hasColumn('clients', 'is_online')) {
                $table->boolean('is_online')->default(false)->after('status');
            }
            if (! Schema::hasColumn('clients', 'online_status')) {
                $table->string('online_status', 20)->default('offline')->after('is_online');
            }
            if (! Schema::hasColumn('clients', 'mikrotik_status')) {
                $table->string('mikrotik_status', 20)->default('offline')->after('online_status');
            }
            if (! Schema::hasColumn('clients', 'session_uptime')) {
                $table->string('session_uptime', 60)->nullable()->after('mikrotik_status');
            }
            if (! Schema::hasColumn('clients', 'last_logout_at')) {
                $table->string('last_logout_at', 60)->nullable()->after('session_uptime');
            }
            if (! Schema::hasColumn('clients', 'sub_zone')) {
                $table->string('sub_zone', 120)->nullable()->after('zone');
            }
            if (! Schema::hasColumn('clients', 'box')) {
                $table->string('box', 80)->nullable()->after('sub_zone');
            }
            if (! Schema::hasColumn('clients', 'olt')) {
                $table->string('olt', 80)->nullable()->after('box');
            }
            if (! Schema::hasColumn('clients', 'protocol')) {
                $table->string('protocol', 30)->default('PPPoE')->after('connection_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            foreach (['is_online', 'online_status', 'mikrotik_status', 'session_uptime', 'last_logout_at', 'sub_zone', 'box', 'olt', 'protocol'] as $col) {
                if (Schema::hasColumn('clients', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
