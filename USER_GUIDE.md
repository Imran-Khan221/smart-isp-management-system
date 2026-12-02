# User Guide & Demo Accounts — SMART ISP

## Demo Login Accounts (Seeded Local Environment)

All seeded demo accounts use the password: `SmartISP@2026`

| Role | Username | Email | Scope |
|---|---|---|---|
| **Super Admin** | `superadmin` | `superadmin@smartisp.local` | Full system access, RBAC role matrix, system settings |
| **Admin** | `admin` | `admin@smartisp.local` | Clients, packages, subscriptions, billing, MikroTik, HR, POPs |
| **Accountant** | `accountant` | `accountant@smartisp.local` | Monthly invoice generation, payment collection, financial reports |
| **Support Staff** | `support` | `support@smartisp.local` | Customer requests, support tickets, categories, replies |
| **Technician** | `technician` | `technician@smartisp.local` | Assigned technical tickets, MikroTik monitoring, POP operations |
| **Customer** | `customer` | `customer@smartisp.local` | Isolated Customer Portal (`ISP-1001`) |

*(You may change passwords immediately after logging in via **Profile & Password**.)*

---

## Core Workflows

### 1. Customer Onboarding
- **Via Request:** Go to **Client Management → New Requests**, submit or review a request, click **Approve**, choose package/POP/MikroTik server, and auto-convert to an active client.
- **Direct Registration:** Go to **Client Management → Add Client**, assign customer ID, package, PPPoE username, and optionally create a Customer Portal login.

### 2. Monthly Billing & Payment Collection
1. Navigate to **Billing & Accounts → Billing List**.
2. Click **Generate Monthly Bills**, select the billing month (`YYYY-MM`), and submit. Active non-waiver subscriptions are billed using their `agreed_price`.
3. Click **Pay** on any unpaid/partial/overdue invoice (or open **Daily Bill Collection → Record Payment**), enter amount, payment method (`Cash`, `bKash`, `Nagad`, `Rocket`, `Bank`), and optional transaction ID.
4. Print or download the **PDF Invoice** or **Official Payment Receipt**.

### 3. MikroTik Integration Guide
- By default, seeded routers operate in **Demo Mode** (`mode = demo`), displaying simulated active PPPoE sessions, simulated backups, and simulated import previews clearly labeled as Demo Mode.
- To connect a real router:
  1. Enable the RouterOS API service on the MikroTik (`/ip service enable api` on port `8728` or custom port) and create a dedicated least-privilege API user.
  2. Edit the server under **MikroTik & Network → MikroTik Servers**, enter the reachable IP, port, credentials, and set **Operation Mode** to **Live Mode**.
  3. Click **Test Connection** (plug icon) to verify live RouterOS API connectivity. All failures and timeouts are logged in **Router Logs**.

### 4. Customer Self-Service Portal
- Customers sign in at `/login` and are routed to `/portal`.
- Customers can view their active package, monthly bills, download PDF invoices, view payment receipts, submit support tickets, reply to staff updates, and change their password.
