#!/usr/bin/env bash

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
chown -R www-data:www-data database storage bootstrap/cache

php artisan migrate --force
php artisan db:seed --force || true

php artisan tinker --execute="
\$role = class_exists(\App\Models\Role::class) ? \App\Models\Role::firstOrCreate(['name' => 'Admin'], ['slug' => 'admin']) : null;
\$user = \App\Models\User::updateOrCreate(
    ['email' => 'admin@smartisp.local'],
    [
        'name' => 'Super Admin',
        'username' => 'admin',
        'password' => \Illuminate\Support\Facades\Hash::make('12345678'),
        'status' => 'active',
        'role_id' => \$role ? \$role->id : 1
    ]
);
" || true

php artisan config:clear
php artisan route:clear
php artisan view:clear

PORT=${PORT:-80}
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/*.conf

exec apache2-foreground
