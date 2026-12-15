<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pops', function (Blueprint $table) {
            if (! Schema::hasColumn('pops', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pops', 'server_id')) {
                $table->foreignId('server_id')->nullable()->after('user_id')->constrained('servers')->nullOnDelete();
            }
            if (! Schema::hasColumn('pops', 'email')) {
                $table->string('email')->nullable()->after('phone');
            }
            if (! Schema::hasColumn('pops', 'company_name')) {
                $table->string('company_name', 150)->nullable()->after('name');
            }
            if (! Schema::hasColumn('pops', 'district')) {
                $table->string('district', 80)->nullable()->after('area');
            }
            if (! Schema::hasColumn('pops', 'upazila')) {
                $table->string('upazila', 80)->nullable()->after('district');
            }
            if (! Schema::hasColumn('pops', 'pop_prefix')) {
                $table->string('pop_prefix', 30)->nullable()->after('code');
            }
            if (! Schema::hasColumn('pops', 'pop_type')) {
                $table->string('pop_type', 30)->default('Prepaid')->after('pop_prefix');
            }
            if (! Schema::hasColumn('pops', 'tariff_name')) {
                $table->string('tariff_name', 100)->nullable()->after('pop_type');
            }
            if (! Schema::hasColumn('pops', 'commission_percent')) {
                $table->decimal('commission_percent', 5, 2)->default(20.00)->after('tariff_name');
            }
            if (! Schema::hasColumn('pops', 'wallet_balance')) {
                $table->decimal('wallet_balance', 12, 2)->default(0)->after('commission_percent');
            }
            if (! Schema::hasColumn('pops', 'min_recharge')) {
                $table->decimal('min_recharge', 10, 2)->default(5.00)->after('wallet_balance');
            }
            if (! Schema::hasColumn('pops', 'client_enabled')) {
                $table->boolean('client_enabled')->default(true)->after('status');
            }
            if (! Schema::hasColumn('pops', 'fund_start')) {
                $table->boolean('fund_start')->default(true)->after('client_enabled');
            }
            if (! Schema::hasColumn('pops', 'is_locked')) {
                $table->boolean('is_locked')->default(false)->after('fund_start');
            }
            if (! Schema::hasColumn('pops', 'full_permission')) {
                $table->boolean('full_permission')->default(false)->after('is_locked');
            }
            if (! Schema::hasColumn('pops', 'pop_menus')) {
                $table->json('pop_menus')->nullable()->after('full_permission');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'pop_id')) {
                $table->foreignId('pop_id')->nullable()->after('role_id')->constrained('pops')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'pop_id')) {
                $table->dropConstrainedForeignId('pop_id');
            }
        });

        Schema::table('pops', function (Blueprint $table) {
            if (Schema::hasColumn('pops', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            if (Schema::hasColumn('pops', 'server_id')) {
                $table->dropConstrainedForeignId('server_id');
            }
            $cols = array_values(array_filter([
                Schema::hasColumn('pops', 'email') ? 'email' : null,
                Schema::hasColumn('pops', 'company_name') ? 'company_name' : null,
                Schema::hasColumn('pops', 'district') ? 'district' : null,
                Schema::hasColumn('pops', 'upazila') ? 'upazila' : null,
                Schema::hasColumn('pops', 'pop_prefix') ? 'pop_prefix' : null,
                Schema::hasColumn('pops', 'pop_type') ? 'pop_type' : null,
                Schema::hasColumn('pops', 'tariff_name') ? 'tariff_name' : null,
                Schema::hasColumn('pops', 'commission_percent') ? 'commission_percent' : null,
                Schema::hasColumn('pops', 'wallet_balance') ? 'wallet_balance' : null,
                Schema::hasColumn('pops', 'min_recharge') ? 'min_recharge' : null,
                Schema::hasColumn('pops', 'client_enabled') ? 'client_enabled' : null,
                Schema::hasColumn('pops', 'fund_start') ? 'fund_start' : null,
                Schema::hasColumn('pops', 'is_locked') ? 'is_locked' : null,
                Schema::hasColumn('pops', 'full_permission') ? 'full_permission' : null,
                Schema::hasColumn('pops', 'pop_menus') ? 'pop_menus' : null,
            ]));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
