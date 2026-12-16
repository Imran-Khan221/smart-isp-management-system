#!/usr/bin/env bash

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
chown -R www-data:www-data database storage bootstrap/cache

php artisan migrate --force || true

php artisan tinker --execute="
if (\Illuminate\Support\Facades\Schema::hasTable('roles') && !\App\Models\Role::where('name', 'super_admin')->exists()) {
    \Illuminate\Support\Facades\Artisan::call('db:seed', [
        '--class' => \Database\Seeders\RolePermissionSeeder::class,
        '--force' => true,
    ]);
}
if (\Illuminate\Support\Facades\Schema::hasTable('users') && !\App\Models\User::where('email', 'admin@smartisp.com')->exists()) {
    \$roleId = \App\Models\Role::where('name', 'super_admin')->value('id')
        ?? \Illuminate\Support\Facades\DB::table('roles')->insertGetId([
            'name' => 'super_admin',
            'display_name' => 'Super Admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    \Illuminate\Support\Facades\DB::table('users')->insert([
        'name' => 'Abu Hanif',
        'username' => 'admin',
        'email' => 'admin@smartisp.com',
        'password' => \Illuminate\Support\Facades\Hash::make('12345678'),
        'status' => 'active',
        'role_id' => \$roleId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
" || true

php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

PORT=${PORT:-80}
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/*.conf

exec apache2-foreground
