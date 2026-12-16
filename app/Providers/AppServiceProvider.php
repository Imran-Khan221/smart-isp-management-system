<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Artisan;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('vendor.pagination.numbers-only');

        try {
            // ১. প্রজেক্টের সব আসল টেবিল ও কলাম (last_login_at, activity_logs সহ) অটোমেটিক তৈরি করবে
            if (!Schema::hasTable('users') || !Schema::hasColumn('users', 'last_login_at')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            // ২. সুপার অ্যাডমিন রোল ও ইউজার না থাকলে তৈরি করবে
            if (Schema::hasTable('users') && DB::table('users')->where('email', 'admin@smartisp.com')->doesntExist()) {
                $roleColumns = Schema::getColumnListing('roles');
                $roleData = ['name' => 'super_admin'];
                if (in_array('slug', $roleColumns)) $roleData['slug'] = 'super_admin';
                if (in_array('display_name', $roleColumns)) $roleData['display_name'] = 'Super Admin';
                if (in_array('created_at', $roleColumns)) {
                    $roleData['created_at'] = now();
                    $roleData['updated_at'] = now();
                }
                $roleId = DB::table('roles')->insertGetId($roleData);

                $userColumns = Schema::getColumnListing('users');
                $userData = [
                    'name' => 'Abu Hanif',
                    'email' => 'admin@smartisp.com',
                    'password' => Hash::make('12345678'),
                ];
                if (in_array('username', $userColumns)) $userData['username'] = 'admin';
                if (in_array('status', $userColumns)) $userData['status'] = 'active';
                if (in_array('role_id', $userColumns)) $userData['role_id'] = $roleId;
                if (in_array('created_at', $userColumns)) {
                    $userData['created_at'] = now();
                    $userData['updated_at'] = now();
                }
                DB::table('users')->insert($userData);
            }
        } catch (\Throwable $e) {
            //
        }
    }
}
