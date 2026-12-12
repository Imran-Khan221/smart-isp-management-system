#!/usr/bin/env bash

mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
touch database/database.sqlite
chown -R www-data:www-data database storage bootstrap/cache

php artisan migrate --force || true
php artisan db:seed --force || true

# সিডার কাজ না করলে সরাসরি অ্যাডমিন ইউজার তৈরি করবে
php artisan tinker --execute="\App\Models\User::updateOrCreate(['email' => 'admin@smartisp.local'], ['name' => 'Super Admin', 'password' => \Illuminate\Support\Facades\Hash::make('12345678')]);" || true

php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

PORT=${PORT:-80}
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/*.conf

exec apache2-foreground
