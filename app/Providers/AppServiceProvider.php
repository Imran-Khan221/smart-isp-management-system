<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        try {
            if (!Schema::hasTable('roles')) {
                Schema::create('roles', function ($table) {
                    $table->id();
                    $table->string('name');
                    $table->string('slug')->nullable();
                    $table->timestamps();
                });
            }
            if (!Schema::hasTable('users')) {
                Schema::create('users', function ($table) {
                    $table->id();
                    $table->string('name');
                    $table->string('username')->unique()->nullable();
                    $table->string('email')->unique();
                    $table->string('password');
                    $table->string('status')->default('active');
                    $table->unsignedBigInteger('role_id')->nullable();
                    $table->rememberToken();
                    $table->timestamps();
                });
            }
            if (DB::table('users')->where('email', 'admin@smartisp.com')->doesntExist()) {
                $roleId = DB::table('roles')->insertGetId([
                    'name' => 'super_admin',
                    'slug' => 'super_admin',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('users')->insert([
                    'name' => 'Abu Hanif',
                    'username' => 'admin',
                    'email' => 'admin@smartisp.com',
                    'password' => Hash::make('12345678'),
                    'status' => 'active',
                    'role_id' => $roleId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        } catch (\Throwable $e) {
            //
        }
    }
}
