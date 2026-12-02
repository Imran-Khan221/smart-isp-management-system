# System Architecture — SMART ISP Management System

## Three-Tier Architecture

1. **Presentation Layer (Blade + Bootstrap 5 + Chart.js):**
   - Reusable Blade components (`x-sidebar`, `x-navbar`, `x-stat-card`, `x-status-badge`, `x-breadcrumbs`, `x-confirm-modal`, `x-pagination`, `x-empty-state`, `x-alert`).
   - Separate layouts for Staff (`layouts/app.blade.php`), Customer Portal (`layouts/portal.blade.php`), and Authentication (`layouts/guest.blade.php`).
2. **Application Layer (Laravel MVC + Services + Middleware):**
   - **Middleware:** `EnsureStaffUser` (`staff`), `EnsureCustomerUser` (`customer`), and `CheckPermission` (`permission:...`) enforce authorization server-side on every protected route.
   - **Form Requests:** `StoreClientRequest`, `UpdateClientRequest`, `StorePaymentRequest`, and controller validation enforce strict input sanitization and uniqueness rules.
   - **Service Layer:**
     - `ClientService`: Atomic client + portal account + initial subscription creation and request conversion.
     - `SubscriptionService`: Package assignment, renewal, and upgrade/downgrade lifecycle.
     - `BillingService`: Transactional monthly batch invoicing and `lockForUpdate()` payment collection with overpayment and duplicate transaction ID protection.
     - `MikroTikService`: Isolated RouterOS API communication (`evilfreelancer/routeros-api-php`) with transparent Demo Mode simulation, timeouts, and operation logging.
     - `ActivityLogger`: Centralized audit logging and user notifications.
3. **Data Layer (MySQL / MariaDB):**
   - Normalized Eloquent models with encrypted casts (`username_encrypted`, `password_encrypted`, `pppoe_password_encrypted`) ensuring secrets are encrypted at rest and hidden from serialization.

## Security Controls

- **Password Hashing:** `bcrypt` via Laravel `Hash::make()`.
- **CSRF & XSS:** `@csrf` on all state-changing forms; Blade `{{ }}` auto-escaping across all views.
- **SQL Injection Prevention:** Parameterized Eloquent & Query Builder queries only.
- **Credential Encryption:** AES-256-CBC via Laravel `Crypt` (`'encrypted'` model casts) for MikroTik API credentials and PPPoE secrets.
- **Login Throttling:** Rate limiting on login attempts (`RateLimiter`).
- **Customer Isolation:** Every customer portal route verifies `$model->client_id === $request->user()->client->id` and aborts with HTTP `403` on mismatch.
