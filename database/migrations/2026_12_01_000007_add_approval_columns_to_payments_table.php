<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('received_by');
            }
            if (! Schema::hasColumn('payments', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('payments', 'approved_by') ? 'approved_by' : null,
                Schema::hasColumn('payments', 'approved_at') ? 'approved_at' : null,
            ]));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
