# Installation Guide — SMART ISP Management System

## Prerequisites

- **PHP:** 8.2+ (tested on PHP 8.3.37) with extensions: `pdo_mysql`, `pdo_sqlite`, `mysqli`, `mbstring`, `openssl`, `curl`, `gd`, `intl`, `zip`, `sockets`, `fileinfo`
- **Composer:** 2.x (tested on 2.11.3)
- **Database:** MySQL 8.0+ or MariaDB 10.6+ / 11.4+

---

## Step-by-Step Setup

1. **Clone or open the project directory:**
   ```bash
   cd path/to/smart-isp
   ```

2. **Install PHP dependencies:**
   ```bash
   composer install
   ```

3. **Create environment configuration:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Configure MySQL / MariaDB in `.env`:**
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=smart_isp
   DB_USERNAME=root
   DB_PASSWORD=
   ```
   Create the database in MySQL/MariaDB:
   ```sql
   CREATE DATABASE smart_isp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Run database migrations and seeders:**
   ```bash
   php artisan migrate --seed
   ```
   To reset and re-seed fresh demo data at any time:
   ```bash
   php artisan migrate:fresh --seed
   ```

6. **Start the local development server:**
   ```bash
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Open `http://127.0.0.1:8000` in your browser.

---

## Running Automated Tests

Tests run in isolation using SQLite `:memory:` configured in `phpunit.xml`:

```bash
php artisan test
```

---

## Troubleshooting

- **SQLSTATE[HY000] [2002] Connection refused:** Ensure MySQL or MariaDB is running on `127.0.0.1:3306`.
- **Missing PHP extensions:** Check `php -m` and enable `pdo_mysql`, `openssl`, `mbstring`, `gd`, and `sockets` in `php.ini`.
- **DomPDF font or image errors:** Ensure `gd` and `mbstring` extensions are enabled in `php.ini`.
- **MikroTik Live Mode timeout:** Verify router IP, API port (`8728`), firewall rules, and RouterOS API service (`/ip service enable api`). Keep `mode = demo` when hardware is unavailable.
