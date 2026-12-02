# SMART ISP Management System

**Course:** CSE 3292 – Software Development III  
**Team Members:** Imran Khan (42240201707), Abu Hanif (42240201680)  
**Target Market:** Small and Medium-Sized Internet Service Providers (ISPs) in Bangladesh  
**Currency:** Bangladeshi Taka (BDT ৳)

---

## Project Overview

SMART ISP Management System is a full-stack, three-tier Laravel web application built to centralize daily ISP operations into one secure platform. It replaces fragmented spreadsheets and manual billing logs with a unified Admin/Staff workspace and a separate isolated Customer Self-Service Portal.

## Technology Stack

- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5.3, Bootstrap Icons, Chart.js 4, Laravel Blade reusable components
- **Backend:** PHP 8.3, Laravel 13 (MVC + Service Layer + Form Request Validation + RBAC Middleware)
- **Database:** MySQL / MariaDB 11.4 (normalized relational schema with PKs, FKs, unique constraints, and indexes)
- **PDF & Reports:** `barryvdh/laravel-dompdf` (PDF invoices), native CSV stream export
- **Router Integration:** `evilfreelancer/routeros-api-php` with Demo Mode and encrypted credentials at rest

## Main Modules

1. **Authentication & RBAC:** Secure session login (username or email), rate limiting, password reset, profile management, and backend-enforced role permissions for **Super Admin**, **Admin**, **Accountant**, **Support Staff**, **Technician**, and **Customer**.
2. **Dynamic Operations Dashboard:** Live database KPIs (Total, Running, Inactive, Waiver, New, Left Clients, Monthly Revenue, Today's Collection, Pending Bills, Open Tickets, Active Packages, Employees) and Chart.js analytics.
3. **Client & Request Management:** Connection request approval/rejection workflow, full client lifecycle (`active`, `inactive`, `suspended`, `pending`, `left`), duplicate ID/PPPoE prevention, and 360-degree customer profiles.
4. **Packages & Subscriptions:** Bandwidth plan CRUD, subscription assignment, renewal, upgrade/downgrade, and historical `agreed_price` preservation.
5. **Billing & Payment Collection (BDT ৳):** Monthly batch invoice generation, custom invoicing, full/partial payments (Cash, Bank, bKash, Nagad, Rocket), atomic DB transactions (`lockForUpdate`), duplicate transaction ID prevention, printable invoices, DomPDF downloads, and official receipts.
6. **MikroTik Server Management:** Encrypted credential storage, Demo Mode simulation & Live RouterOS API integration, active PPPoE session view, configuration backups, router secret import, CSV bulk import, and operation logs.
7. **Support & Ticketing:** Categorized tickets with SLA tracking, priority levels, staff assignment, internal staff notes, and customer portal replies.
8. **Customer Self-Service Portal:** Strictly isolated portal (`EnsureCustomerUser` + ownership checks) for viewing packages, invoices, PDF downloads, payment receipts, and support tickets.
9. **HR, POPs & Reports:** Employee roster, leave approvals, technical tasks, POP hubs, dynamic network topology diagram, financial reports, CSV exports, activity logs, and notifications.

## Quick Start

See [INSTALLATION.md](INSTALLATION.md) for complete setup instructions and [USER_GUIDE.md](USER_GUIDE.md) for demo login credentials and workflows.
