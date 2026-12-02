# Database Design & ER Diagram — SMART ISP

## Normalization Summary

- **1NF:** All columns store atomic values; multi-valued relationships (invoice line items, multiple partial payments per invoice, ticket replies, role permissions) are stored in separate child/junction tables.
- **2NF:** Junction table `role_permissions` uses a composite primary key `(role_id, permission_id)` with no partial key dependencies.
- **3NF:** Non-key attributes depend strictly on their entity's primary key (`roles`, `permissions`, `pops`, `packages`, `support_categories`). Financial snapshots (`subscriptions.agreed_price`, `invoices.total_amount`, `invoice_items.unit_price`) are intentionally captured at transaction time so future package price updates never alter past invoices.

---

## Core Tables & Constraints

| Table | Purpose | Key Constraints |
|---|---|---|
| `roles` | System roles (`super_admin`, `admin`, `accountant`, `support_staff`, `technician`, `customer`) | PK `id`, UNIQUE `name` |
| `permissions` | Granular permission keys | PK `id`, UNIQUE `key` |
| `role_permissions` | Many-to-many role-permission mapping | Composite PK `(role_id, permission_id)`, FKs cascade |
| `users` | Login accounts | PK `id`, FK `role_id`, UNIQUE `username`, UNIQUE `email` |
| `pops` | Point of Presence hubs | PK `id`, UNIQUE `code` |
| `employees` | Staff HR records | PK `id`, FK UNIQUE `user_id`, FK `pop_id`, UNIQUE `employee_code` |
| `servers` | MikroTik router nodes | PK `id`, FK `pop_id`, encrypted `username_encrypted` & `password_encrypted` |
| `server_backups` | Router backup metadata | PK `id`, FK `server_id`, FK `created_by` |
| `packages` | Internet broadband plans | PK `id`, UNIQUE `code`, UNIQUE `name` |
| `clients` | ISP customer records | PK `id`, FK UNIQUE `user_id` (nullable), UNIQUE `customer_id`, UNIQUE `pppoe_username` |
| `customer_requests` | New connection requests | PK `id`, UNIQUE `request_number`, FKs `pop_id`, `package_id`, `converted_client_id` |
| `subscriptions` | Customer package assignments | PK `id`, FKs `client_id`, `package_id`, `agreed_price` |
| `invoices` | Monthly/custom bills | PK `id`, UNIQUE `invoice_number`, UNIQUE `(subscription_id, billing_month)` |
| `invoice_items` | Line items on invoices | PK `id`, FK `invoice_id` |
| `payments` | Financial payment transactions | PK `id`, UNIQUE `receipt_number`, UNIQUE `transaction_id`, FKs `invoice_id`, `client_id`, `received_by` |
| `support_categories` | Ticket categories & SLA hours | PK `id`, UNIQUE `name`, UNIQUE `slug` |
| `support_tickets` | Customer complaints/tickets | PK `id`, UNIQUE `ticket_number`, FKs `client_id`, `category_id`, `assigned_to` |
| `ticket_replies` | Ticket conversation & internal notes | PK `id`, FKs `ticket_id`, `user_id` |
| `router_operation_logs` | MikroTik API/Demo execution logs | PK `id`, FKs `server_id`, `client_id`, `requested_by` |
| `notifications` | User alerts & portal notifications | PK `id`, FK `user_id` |
| `activity_logs` | System-wide audit trail | PK `id`, FK `user_id` |
| `settings` | Key-value system configuration | PK `id`, UNIQUE `key` |
| `employee_leaves` | Staff leave applications | PK `id`, FKs `employee_id`, `approved_by` |
| `employee_tasks` | Technical & field task assignments | PK `id`, FKs `employee_id`, `client_id`, `assigned_by` |

---

## Entity Relationship Diagram (Mermaid)

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    ROLES ||--o{ ROLE_PERMISSIONS : has
    PERMISSIONS ||--o{ ROLE_PERMISSIONS : granted_via
    USERS ||--o| EMPLOYEES : staff_profile
    USERS ||--o| CLIENTS : portal_account
    POPS ||--o{ EMPLOYEES : hosts
    POPS ||--o{ SERVERS : houses
    POPS ||--o{ CLIENTS : serves
    PACKAGES ||--o{ CLIENTS : current_plan
    PACKAGES ||--o{ SUBSCRIPTIONS : billed_plan
    SERVERS ||--o{ CLIENTS : authenticates
    SERVERS ||--o{ SERVER_BACKUPS : snapshots
    SERVERS ||--o{ ROUTER_OPERATION_LOGS : logs
    CLIENTS ||--o{ SUBSCRIPTIONS : holds
    SUBSCRIPTIONS ||--o{ INVOICES : generates
    CLIENTS ||--o{ INVOICES : receives
    INVOICES ||--o{ INVOICE_ITEMS : contains
    INVOICES ||--o{ PAYMENTS : settled_by
    CLIENTS ||--o{ PAYMENTS : pays
    USERS ||--o{ PAYMENTS : collects
    SUPPORT_CATEGORIES ||--o{ SUPPORT_TICKETS : classifies
    CLIENTS ||--o{ SUPPORT_TICKETS : opens
    EMPLOYEES ||--o{ SUPPORT_TICKETS : assigned_to
    SUPPORT_TICKETS ||--o{ TICKET_REPLIES : tracks
    USERS ||--o{ ACTIVITY_LOGS : audits
    USERS ||--o{ NOTIFICATIONS : receives
```
