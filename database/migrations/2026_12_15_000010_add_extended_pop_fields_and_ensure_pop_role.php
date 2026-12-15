<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pops', function (Blueprint $table) {
            if (! Schema::hasColumn('pops', 'phone_secondary')) {
                $table->string('phone_secondary', 30)->nullable()->after('phone');
            }
            if (! Schema::hasColumn('pops', 'nid_number')) {
                $table->string('nid_number', 50)->nullable()->after('phone_secondary');
            }
            if (! Schema::hasColumn('pops', 'set_prefix_in_username')) {
                $table->boolean('set_prefix_in_username')->default(false)->after('pop_prefix');
            }
            if (! Schema::hasColumn('pops', 'logo_path')) {
                $table->string('logo_path')->nullable()->after('address');
            }
            if (! Schema::hasColumn('pops', 'can_disable_clients')) {
                $table->boolean('can_disable_clients')->default(true)->after('client_enabled');
            }
            if (! Schema::hasColumn('pops', 'min_balance')) {
                $table->decimal('min_balance', 12, 2)->default(0)->after('min_recharge');
            }
        });

        // Ensure pop_user role always exists even on existing deployments that run migrate without re-seeding
        if (Schema::hasTable('roles')) {
            $popRole = Role::firstOrCreate(
                ['name' => 'pop_user'],
                [
                    'display_name' => 'POP Operator',
                    'description' => 'Branch POP operator / reseller with scoped POP access and menu permissions',
                ]
            );

            if (Schema::hasTable('permissions') && $popRole->permissions()->count() === 0) {
                $permIds = Permission::whereIn('key', [
                    'dashboard.view',
                    'clients.view',
                    'clients.manage',
                    'packages.view',
                    'subscriptions.manage',
                    'invoices.view',
                    'invoices.manage',
                    'payments.record',
                    'mikrotik.view',
                    'tickets.view',
                    'tickets.manage',
                    'requests.manage',
                    'pops.manage',
                ])->pluck('id')->all();
                if (! empty($permIds)) {
                    $popRole->permissions()->syncWithoutDetaching($permIds);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('pops', function (Blueprint $table) {
            foreach (['phone_secondary', 'nid_number', 'set_prefix_in_username', 'logo_path', 'can_disable_clients', 'min_balance'] as $col) {
                if (Schema::hasColumn('pops', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
