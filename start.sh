#!/usr/bin/env bash

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
chown -R www-data:www-data database storage bootstrap/cache

php artisan migrate --force || true

php artisan tinker --execute="
\$schema = \Illuminate\Support\Facades\Schema::class;
if (!\$schema::hasTable('roles')) {
    \$schema::create('roles', function (\$table) {
        \$table->id();
        \$table->string('name');
        \$table->string('slug')->nullable();
        \$table->timestamps();
    });
}
if (!\$schema::hasTable('users')) {
    \$schema::create('users', function (\$table) {
        \$table->id();
        \$table->string('name');
        \$table->string('username')->unique()->nullable();
        \$table->string('email')->unique();
        \$table->string('password');
        \$table->string('status')->default('active');
        \$table->unsignedBigInteger('role_id')->nullable();
        \$table->rememberToken();
        \$table->timestamps();
    });
}
if (!\App\Models\User::where('email', 'admin@smartisp.com')->exists()) {
    \$roleId = \Illuminate\Support\Facades\DB::table('roles')->insertGetId([
        'name' => 'super_admin',
        'slug' => 'super_admin',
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
