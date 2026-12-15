<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\CustomerRequest;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\EmployeeTask;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Server;
use App\Models\Setting;
use App\Models\Subscription;
use App\Models\SupportCategory;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\MikroTikService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Settings
        $settings = [
            ['group' => 'company', 'key' => 'company_name', 'value' => 'Smart ISP Bangladesh Ltd.', 'type' => 'string'],
            ['group' => 'company', 'key' => 'company_tagline', 'value' => 'Reliable Fiber Broadband & Enterprise Connectivity', 'type' => 'string'],
            ['group' => 'company', 'key' => 'company_phone', 'value' => '+880 1700-000100', 'type' => 'string'],
            ['group' => 'company', 'key' => 'company_email', 'value' => 'support@smartisp.local', 'type' => 'string'],
            ['group' => 'company', 'key' => 'company_address', 'value' => 'House 42, Road 11, Banani, Dhaka-1213, Bangladesh', 'type' => 'string'],
            ['group' => 'billing', 'key' => 'currency_symbol', 'value' => '৳', 'type' => 'string'],
            ['group' => 'billing', 'key' => 'invoice_due_day', 'value' => '10', 'type' => 'integer'],
            ['group' => 'mikrotik', 'key' => 'mikrotik_default_mode', 'value' => 'live', 'type' => 'string'],
        ];
        foreach ($settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], $s);
        }

        // POPs (with Server links, User Percentage, Tariff, Wallet Balance, & POP User Logins)
        $popsData = [
            [
                'code' => 'POP-DHK-01', 'pop_prefix' => 'MRP', 'pop_type' => 'Prepaid', 'tariff_name' => 'CHAHAT',
                'commission_percent' => 25.00, 'wallet_balance' => 5000.00, 'name' => 'Mirpur-10 Core POP',
                'company_name' => 'Mirpur Fiber Network', 'area' => 'Mirpur', 'district' => 'DHAKA', 'upazila' => 'Mirpur',
                'address' => 'Plot 14, Mirpur-10 Circle, Dhaka', 'contact_person' => 'Engr. Tariqul Islam',
                'phone' => '01711-100201', 'email' => 'pop_mirpur@smartisp.local', 'upstream_provider' => 'Summit Communications',
                'capacity_gbps' => 40.00, 'status' => 'active', 'client_enabled' => true, 'fund_start' => true, 'is_locked' => false,
                'full_permission' => false, 'pop_menus' => ['CLIENT', 'BILLING', 'MONITORING', 'CLIENT SUPPORT', 'FUND HISTORY'],
                'pop_username' => 'pop_mirpur',
            ],
            [
                'code' => 'POP-DHK-02', 'pop_prefix' => 'UTR', 'pop_type' => 'Prepaid', 'tariff_name' => 'CHAHAT',
                'commission_percent' => 30.00, 'wallet_balance' => 8500.00, 'name' => 'Uttara Sector-7 POP',
                'company_name' => 'Uttara Link ISP', 'area' => 'Uttara', 'district' => 'DHAKA', 'upazila' => 'Uttara',
                'address' => 'House 8, Road 4, Sector 7, Uttara', 'contact_person' => 'Mehedi Hasan',
                'phone' => '01711-100202', 'email' => 'pop_uttara@smartisp.local', 'upstream_provider' => 'Fiber@Home',
                'capacity_gbps' => 25.00, 'status' => 'active', 'client_enabled' => true, 'fund_start' => true, 'is_locked' => false,
                'full_permission' => true, 'pop_menus' => Pop::MENU_LIST,
                'pop_username' => 'pop_uttara',
            ],
            [
                'code' => 'POP-DHK-03', 'pop_prefix' => 'DMD', 'pop_type' => 'Postpaid', 'tariff_name' => 'CHAHAT',
                'commission_percent' => 20.00, 'wallet_balance' => 3000.00, 'name' => 'Dhanmondi 27 POP',
                'company_name' => 'Dhanmondi Broadband', 'area' => 'Dhanmondi', 'district' => 'DHAKA', 'upazila' => 'Dhanmondi',
                'address' => 'Road 27, Dhanmondi, Dhaka', 'contact_person' => 'Sabbir Ahmed',
                'phone' => '01711-100203', 'email' => 'pop_dhanmondi@smartisp.local', 'upstream_provider' => 'BTCL / Mango',
                'capacity_gbps' => 20.00, 'status' => 'active', 'client_enabled' => true, 'fund_start' => true, 'is_locked' => false,
                'full_permission' => false, 'pop_menus' => ['CLIENT', 'BILLING', 'MONITORING'],
                'pop_username' => 'pop_dhanmondi',
            ],
            [
                'code' => 'POP-DHK-04', 'pop_prefix' => 'MDP', 'pop_type' => 'Prepaid', 'tariff_name' => 'CHAHAT',
                'commission_percent' => 20.00, 'wallet_balance' => 1200.00, 'name' => 'Mohammadpur Ring Road POP',
                'company_name' => 'Mohammadpur Net', 'area' => 'Mohammadpur', 'district' => 'DHAKA', 'upazila' => 'Mohammadpur',
                'address' => 'Shia Mosque Moor, Mohammadpur', 'contact_person' => 'Kamrul Hasan',
                'phone' => '01711-100204', 'email' => 'pop_mohammadpur@smartisp.local', 'upstream_provider' => 'Summit Communications',
                'capacity_gbps' => 15.00, 'status' => 'maintenance', 'client_enabled' => true, 'fund_start' => true, 'is_locked' => false,
                'full_permission' => false, 'pop_menus' => ['CLIENT', 'BILLING'],
                'pop_username' => 'pop_mohammadpur',
            ],
        ];
        $roles = Role::all()->keyBy('name');
        $password = Hash::make('SmartISP@2026');

        $pops = collect($popsData)->map(function ($p) use ($roles, $password) {
            $popUsername = $p['pop_username'];
            unset($p['pop_username']);
            $pop = Pop::updateOrCreate(['code' => $p['code']], $p);

            if (isset($roles['pop_user'])) {
                $popUser = User::updateOrCreate(
                    ['username' => $popUsername],
                    [
                        'role_id' => $roles['pop_user']->id,
                        'pop_id' => $pop->id,
                        'name' => $p['contact_person'].' (POP)',
                        'email' => $p['email'],
                        'phone' => $p['phone'],
                        'status' => 'active',
                        'password' => $password,
                    ]
                );
                $pop->update(['user_id' => $popUser->id]);
            }

            return $pop;
        });

        // Staff Users & Employees

        $staffUsers = [
            ['role' => 'super_admin', 'username' => 'superadmin', 'name' => 'Imran Khan (Owner)', 'email' => 'superadmin@smartisp.local', 'phone' => '01710-000001', 'code' => 'EMP-001', 'dept' => 'Management', 'desig' => 'Managing Director', 'salary' => 75000, 'pop' => 0],
            ['role' => 'admin', 'username' => 'admin', 'name' => 'Abu Hanif', 'email' => 'admin@smartisp.local', 'phone' => '01710-000002', 'code' => 'EMP-002', 'dept' => 'Operations', 'desig' => 'ISP Administrator', 'salary' => 45000, 'pop' => 0],
            ['role' => 'accountant', 'username' => 'accountant', 'name' => 'Nusrat Jahan', 'email' => 'accountant@smartisp.local', 'phone' => '01710-000003', 'code' => 'EMP-003', 'dept' => 'Finance', 'desig' => 'Senior Accountant', 'salary' => 36000, 'pop' => 0],
            ['role' => 'support_staff', 'username' => 'support', 'name' => 'Rafiqul Islam', 'email' => 'support@smartisp.local', 'phone' => '01710-000004', 'code' => 'EMP-004', 'dept' => 'Customer Care', 'desig' => 'Support Executive', 'salary' => 26000, 'pop' => 1],
            ['role' => 'technician', 'username' => 'technician', 'name' => 'Mahmudul Hasan', 'email' => 'technician@smartisp.local', 'phone' => '01710-000005', 'code' => 'EMP-005', 'dept' => 'Network Ops', 'desig' => 'Senior Network Technician', 'salary' => 30000, 'pop' => 0],
            ['role' => 'technician', 'username' => 'tech2', 'name' => 'Tanvir Hossain', 'email' => 'tech2@smartisp.local', 'phone' => '01710-000006', 'code' => 'EMP-006', 'dept' => 'Network Ops', 'desig' => 'Fiber Technician', 'salary' => 24000, 'pop' => 2],
        ];

        $employees = collect();
        $usersByRole = [];
        foreach ($staffUsers as $su) {
            $user = User::updateOrCreate(
                ['email' => $su['email']],
                [
                    'role_id' => $roles[$su['role']]->id,
                    'name' => $su['name'],
                    'username' => $su['username'],
                    'phone' => $su['phone'],
                    'status' => 'active',
                    'password' => $password,
                ]
            );
            $usersByRole[$su['role']] = $user;

            $emp = Employee::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'pop_id' => $pops[$su['pop']]->id,
                    'employee_code' => $su['code'],
                    'name' => $su['name'],
                    'phone' => $su['phone'],
                    'email' => $su['email'],
                    'department' => $su['dept'],
                    'designation' => $su['desig'],
                    'salary' => $su['salary'],
                    'joining_date' => now()->subMonths(14)->toDateString(),
                    'status' => 'active',
                ]
            );
            $employees->push($emp);
        }

        // MikroTik Servers (Live Mode by default; update IP/credentials in MikroTik Server to connect your physical router)
        $serversData = [
            ['pop_id' => $pops[0]->id, 'name' => 'Mirpur-Core-CCR1036', 'host' => '103.110.45.10', 'api_port' => 8728, 'username_encrypted' => 'api_admin_mirpur', 'password_encrypted' => 'DemoRouterPass#1', 'routeros_version' => 'v7.14.2', 'timeout_seconds' => 1, 'mode' => 'live', 'is_enabled' => true, 'connection_status' => 'disconnected', 'last_synced_at' => null],
            ['pop_id' => $pops[1]->id, 'name' => 'Uttara-Edge-RB4011', 'host' => '103.110.45.22', 'api_port' => 8728, 'username_encrypted' => 'api_admin_uttara', 'password_encrypted' => 'DemoRouterPass#2', 'routeros_version' => 'v7.13.5', 'timeout_seconds' => 1, 'mode' => 'live', 'is_enabled' => true, 'connection_status' => 'disconnected', 'last_synced_at' => null],
            ['pop_id' => $pops[2]->id, 'name' => 'Dhanmondi-Dist-RB5009', 'host' => '103.110.45.34', 'api_port' => 8728, 'username_encrypted' => 'api_admin_dhanmondi', 'password_encrypted' => 'DemoRouterPass#3', 'routeros_version' => 'v6.49.13', 'timeout_seconds' => 1, 'mode' => 'live', 'is_enabled' => true, 'connection_status' => 'disconnected', 'last_synced_at' => null],
        ];
        $servers = collect($serversData)->map(fn ($srv) => Server::updateOrCreate(['name' => $srv['name']], $srv));
        $pops[0]->update(['server_id' => $servers[0]->id]);
        $pops[1]->update(['server_id' => $servers[1]->id]);
        $pops[2]->update(['server_id' => $servers[2]->id]);
        $pops[3]->update(['server_id' => $servers[2]->id]);

        // Packages (BDT ৳)
        $packagesData = [
            ['code' => 'PKG-15M', 'name' => 'Starter 15 Mbps', 'download_speed_mbps' => 15, 'upload_speed_mbps' => 15, 'monthly_price' => 600, 'installation_fee' => 1000, 'validity_days' => 30, 'mikrotik_profile' => '15M-Home', 'description' => 'Ideal for browsing, social media, and HD streaming for 1-2 devices.', 'status' => 'active'],
            ['code' => 'PKG-25M', 'name' => 'Home Plus 25 Mbps', 'download_speed_mbps' => 25, 'upload_speed_mbps' => 25, 'monthly_price' => 800, 'installation_fee' => 1000, 'validity_days' => 30, 'mikrotik_profile' => '25M-Plus', 'description' => 'Smooth Full-HD streaming, online classes, and remote work.', 'status' => 'active'],
            ['code' => 'PKG-40M', 'name' => 'Family Pro 40 Mbps', 'download_speed_mbps' => 40, 'upload_speed_mbps' => 40, 'monthly_price' => 1200, 'installation_fee' => 500, 'validity_days' => 30, 'mikrotik_profile' => '40M-Pro', 'description' => 'Low-latency gaming, 4K streaming, and smart home connectivity.', 'status' => 'active'],
            ['code' => 'PKG-60M', 'name' => 'Turbo Fiber 60 Mbps', 'download_speed_mbps' => 60, 'upload_speed_mbps' => 60, 'monthly_price' => 1600, 'installation_fee' => 0, 'validity_days' => 30, 'mikrotik_profile' => '60M-Turbo', 'description' => 'High-speed dual-band fiber for power users and freelancers.', 'status' => 'active'],
            ['code' => 'PKG-100M', 'name' => 'Corporate 100 Mbps', 'download_speed_mbps' => 100, 'upload_speed_mbps' => 100, 'monthly_price' => 2500, 'installation_fee' => 0, 'validity_days' => 30, 'mikrotik_profile' => '100M-Corp', 'description' => 'Dedicated priority routing for offices and SMEs.', 'status' => 'active'],
        ];
        $packages = collect($packagesData)->map(fn ($pkg) => Package::updateOrCreate(['code' => $pkg['code']], $pkg));

        // Seed CHAHAT Tariff mapped to real Packages
        Setting::updateOrCreate(
            ['key' => 'pop_tariffs_list'],
            [
                'group' => 'pop',
                'value' => json_encode([
                    [
                        'id' => 1,
                        'name' => 'CHAHAT',
                        'assigned_pops' => $pops->pluck('name')->implode(', '),
                        'packages_summary' => 'Starter 15 Mbps (৳500), Home Plus 25 Mbps (৳700), Family Pro 40 Mbps (৳1,100), Turbo Fiber 60 Mbps (৳1,500), Corporate 100 Mbps (৳2,300)',
                        'server_name' => $servers[0]->name,
                        'profiles_summary' => 'Chahat-15M, Chahat-25M, Chahat-40M, Chahat-60M, Chahat-100M',
                        'created_on' => now()->format('d M Y'),
                        'created_by' => 'admin',
                        'tariff_type' => 'Custom',
                        'items' => [
                            ['package_id' => $packages[0]->id, 'package' => $packages[0]->name, 'server' => $servers[0]->name, 'protocol' => 'PPPoE', 'profile' => 'Chahat-15M', 'rate' => 500, 'validity' => 30, 'min_days' => 1],
                            ['package_id' => $packages[1]->id, 'package' => $packages[1]->name, 'server' => $servers[0]->name, 'protocol' => 'PPPoE', 'profile' => 'Chahat-25M', 'rate' => 700, 'validity' => 30, 'min_days' => 1],
                            ['package_id' => $packages[2]->id, 'package' => $packages[2]->name, 'server' => $servers[0]->name, 'protocol' => 'PPPoE', 'profile' => 'Chahat-40M', 'rate' => 1100, 'validity' => 30, 'min_days' => 1],
                            ['package_id' => $packages[3]->id, 'package' => $packages[3]->name, 'server' => $servers[0]->name, 'protocol' => 'PPPoE', 'profile' => 'Chahat-60M', 'rate' => 1500, 'validity' => 30, 'min_days' => 1],
                            ['package_id' => $packages[4]->id, 'package' => $packages[4]->name, 'server' => $servers[0]->name, 'protocol' => 'PPPoE', 'profile' => 'Chahat-100M', 'rate' => 2300, 'validity' => 30, 'min_days' => 1],
                        ],
                    ],
                ]),
            ]
        );

        // Clients (20 realistic clients including a primary demo customer login!)
        $clientSpecs = [
            ['cid' => 'ISP-1001', 'name' => 'Tariq Mahmud', 'phone' => '01811-223301', 'email' => 'customer@smartisp.local', 'username' => 'customer', 'area' => 'Mirpur', 'addr' => 'House 12, Block C, Mirpur-10', 'pop' => 0, 'pkg' => 2, 'srv' => 0, 'status' => 'active', 'waiver' => false, 'months_ago' => 6],
            ['cid' => 'ISP-1002', 'name' => 'Farhana Yasmin', 'phone' => '01811-223302', 'email' => 'farhana@client.smartisp.local', 'username' => 'isp1002', 'area' => 'Mirpur', 'addr' => 'Flat 4B, Road 5, Mirpur-11', 'pop' => 0, 'pkg' => 1, 'srv' => 0, 'status' => 'active', 'waiver' => false, 'months_ago' => 5],
            ['cid' => 'ISP-1003', 'name' => 'Ariful Islam', 'phone' => '01811-223303', 'email' => 'ariful@client.smartisp.local', 'username' => 'isp1003', 'area' => 'Uttara', 'addr' => 'House 29, Sector 7, Uttara', 'pop' => 1, 'pkg' => 3, 'srv' => 1, 'status' => 'active', 'waiver' => false, 'months_ago' => 5],
            ['cid' => 'ISP-1004', 'name' => 'Nadia Sultana', 'phone' => '01811-223304', 'email' => null, 'username' => null, 'area' => 'Dhanmondi', 'addr' => 'Apt 6A, Road 9A, Dhanmondi', 'pop' => 2, 'pkg' => 2, 'srv' => 2, 'status' => 'active', 'waiver' => false, 'months_ago' => 4],
            ['cid' => 'ISP-1005', 'name' => 'Shafiqur Rahman', 'phone' => '01811-223305', 'email' => null, 'username' => null, 'area' => 'Mirpur', 'addr' => 'House 7, Section 6, Mirpur', 'pop' => 0, 'pkg' => 4, 'srv' => 0, 'status' => 'active', 'waiver' => false, 'months_ago' => 4],
            ['cid' => 'ISP-1006', 'name' => 'Md. Rubel Mia', 'phone' => '01811-223306', 'email' => null, 'username' => null, 'area' => 'Uttara', 'addr' => 'Road 12, Sector 10, Uttara', 'pop' => 1, 'pkg' => 0, 'srv' => 1, 'status' => 'active', 'waiver' => false, 'months_ago' => 3],
            ['cid' => 'ISP-1007', 'name' => 'Tasnim Tabassum', 'phone' => '01811-223307', 'email' => null, 'username' => null, 'area' => 'Dhanmondi', 'addr' => 'House 19, Satmasjid Road', 'pop' => 2, 'pkg' => 3, 'srv' => 2, 'status' => 'active', 'waiver' => false, 'months_ago' => 3],
            ['cid' => 'ISP-1008', 'name' => 'Zahirul Haque', 'phone' => '01811-223308', 'email' => null, 'username' => null, 'area' => 'Mohammadpur', 'addr' => 'Block D, Lalmatia, Dhaka', 'pop' => 3, 'pkg' => 1, 'srv' => 2, 'status' => 'active', 'waiver' => false, 'months_ago' => 2],
            ['cid' => 'ISP-1009', 'name' => 'Al-Amin Traders', 'phone' => '01811-223309', 'email' => null, 'username' => null, 'area' => 'Mirpur', 'addr' => 'Suite 302, Mirpur-10 Commercial', 'pop' => 0, 'pkg' => 4, 'srv' => 0, 'status' => 'active', 'waiver' => false, 'months_ago' => 2],
            ['cid' => 'ISP-1010', 'name' => 'Masud Rana', 'phone' => '01811-223310', 'email' => null, 'username' => null, 'area' => 'Uttara', 'addr' => 'House 3, Road 7, Sector 4', 'pop' => 1, 'pkg' => 1, 'srv' => 1, 'status' => 'active', 'waiver' => true, 'months_ago' => 4],
            ['cid' => 'ISP-1011', 'name' => 'Sadia Afrin', 'phone' => '01811-223311', 'email' => null, 'username' => null, 'area' => 'Mirpur', 'addr' => 'Lane 4, Kazipara, Mirpur', 'pop' => 0, 'pkg' => 2, 'srv' => 0, 'status' => 'active', 'waiver' => false, 'months_ago' => 0],
            ['cid' => 'ISP-1012', 'name' => 'Rakibul Hasan', 'phone' => '01811-223312', 'email' => null, 'username' => null, 'area' => 'Dhanmondi', 'addr' => 'House 55, Jigatola, Dhaka', 'pop' => 2, 'pkg' => 1, 'srv' => 2, 'status' => 'active', 'waiver' => false, 'months_ago' => 0],
            ['cid' => 'ISP-1013', 'name' => 'Hasibul Karim', 'phone' => '01811-223313', 'email' => null, 'username' => null, 'area' => 'Uttara', 'addr' => 'Sector 13, Garib-E-Newaz Ave', 'pop' => 1, 'pkg' => 2, 'srv' => 1, 'status' => 'inactive', 'waiver' => false, 'months_ago' => 3],
            ['cid' => 'ISP-1014', 'name' => 'Mitu Akter', 'phone' => '01811-223314', 'email' => null, 'username' => null, 'area' => 'Mohammadpur', 'addr' => 'Tajmahal Road, Mohammadpur', 'pop' => 3, 'pkg' => 0, 'srv' => 2, 'status' => 'suspended', 'waiver' => false, 'months_ago' => 2],
            ['cid' => 'ISP-1015', 'name' => 'Jamil Chowdhury', 'phone' => '01811-223315', 'email' => null, 'username' => null, 'area' => 'Mirpur', 'addr' => 'Shewrapara Main Road', 'pop' => 0, 'pkg' => 1, 'srv' => 0, 'status' => 'pending', 'waiver' => false, 'months_ago' => 0],
            ['cid' => 'ISP-1016', 'name' => 'Naimur Rahman', 'phone' => '01811-223316', 'email' => null, 'username' => null, 'area' => 'Dhanmondi', 'addr' => 'Green Road, Dhaka', 'pop' => 2, 'pkg' => 0, 'srv' => 2, 'status' => 'left', 'waiver' => false, 'months_ago' => 5],
            ['cid' => 'ISP-1017', 'name' => 'Sabina Yasmin', 'phone' => '01811-223317', 'email' => null, 'username' => null, 'area' => 'Uttara', 'addr' => 'House 44, Sector 11, Uttara', 'pop' => 1, 'pkg' => 2, 'srv' => 1, 'status' => 'left', 'waiver' => false, 'months_ago' => 6],
        ];

        $clients = collect();
        foreach ($clientSpecs as $idx => $spec) {
            $userId = null;
            if (! empty($spec['username'])) {
                $portalUser = User::updateOrCreate(
                    ['email' => $spec['email']],
                    [
                        'role_id' => $roles['customer']->id,
                        'name' => $spec['name'],
                        'username' => $spec['username'],
                        'phone' => $spec['phone'],
                        'status' => 'active',
                        'password' => $password,
                    ]
                );
                $userId = $portalUser->id;
            }

            $pkg = $packages[$spec['pkg']];
            $installDate = now()->subMonths($spec['months_ago'])->startOfMonth()->addDays($idx % 12);

            $client = Client::updateOrCreate(
                ['customer_id' => $spec['cid']],
                [
                    'user_id' => $userId,
                    'pop_id' => $pops[$spec['pop']]->id,
                    'package_id' => $pkg->id,
                    'server_id' => $servers[$spec['srv']]->id,
                    'assigned_technician_id' => $employees[4 + ($idx % 2)]->id,
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'email' => $spec['email'],
                    'address' => $spec['addr'],
                    'area' => $spec['area'],
                    'zone' => $spec['area'].' Zone A',
                    'sub_zone' => 'Section-'.(($idx % 3) + 1).' Block-'.chr(65 + ($idx % 3)),
                    'box' => 'TJ-Box-0'.(($idx % 3) + 1),
                    'olt' => 'OLT-'.($spec['pop'] === 0 ? 'Mirpur-01' : 'Uttara-02'),
                    'connection_type' => $idx % 4 === 3 ? 'UTP Cable' : 'Optical Fiber',
                    'protocol' => 'PPPoE',
                    'pppoe_username' => strtolower(str_replace('-', '', $spec['cid'])).'_pppoe',
                    'pppoe_password_encrypted' => 'PppSecret#'.(100 + $idx),
                    'ip_address' => '10.10.'.($spec['pop'] + 1).'.'.(20 + $idx),
                    'mac_address' => null,
                    'installation_date' => $installDate->toDateString(),
                    'subscription_start_date' => $installDate->toDateString(),
                    'monthly_fee' => $spec['waiver'] ? 0 : $pkg->monthly_price,
                    'is_waiver' => $spec['waiver'],
                    'status' => $spec['status'],
                    'is_online' => false,
                    'online_status' => 'offline',
                    'mikrotik_status' => 'offline',
                    'left_at' => $spec['status'] === 'left' ? now()->subDays(18)->toDateString() : null,
                    'left_reason' => $spec['status'] === 'left' ? 'Relocated outside coverage area' : null,
                ]
            );
            $clients->push($client);

            // Subscription
            $subStatus = match ($spec['status']) {
                'active' => 'active',
                'left' => 'cancelled',
                default => 'suspended',
            };
            Subscription::updateOrCreate(
                ['client_id' => $client->id, 'package_id' => $pkg->id],
                [
                    'start_date' => $installDate->toDateString(),
                    'expiry_date' => now()->addDays(15 + ($idx % 10))->toDateString(),
                    'billing_cycle' => 'monthly',
                    'agreed_price' => $spec['waiver'] ? 0 : $pkg->monthly_price,
                    'status' => $subStatus,
                    'auto_renew' => true,
                    'created_by' => $usersByRole['admin']->id,
                ]
            );
        }

        // Customer Requests
        $requests = [
            ['request_number' => 'REQ-2026-001', 'name' => 'Kamal Uddin', 'phone' => '01911-445501', 'email' => 'kamal@example.com', 'address' => 'House 18, Road 3, Mirpur-12', 'area' => 'Mirpur', 'pop_id' => $pops[0]->id, 'package_id' => $packages[1]->id, 'connection_type' => 'PPPoE', 'preferred_date' => now()->addDays(1)->toDateString(), 'status' => 'pending', 'notes' => 'Needs fiber drop from main pole.'],
            ['request_number' => 'REQ-2026-002', 'name' => 'Sumaiya Akter', 'phone' => '01911-445502', 'email' => 'sumaiya@example.com', 'address' => 'Flat 2A, Sector 11, Uttara', 'area' => 'Uttara', 'pop_id' => $pops[1]->id, 'package_id' => $packages[2]->id, 'connection_type' => 'PPPoE', 'preferred_date' => now()->addDays(2)->toDateString(), 'status' => 'pending', 'notes' => 'Morning installation preferred.'],
            ['request_number' => 'REQ-2026-003', 'name' => 'Faisal Ahmed', 'phone' => '01911-445503', 'email' => null, 'address' => 'Road 15, Dhanmondi', 'area' => 'Dhanmondi', 'pop_id' => $pops[2]->id, 'package_id' => $packages[0]->id, 'connection_type' => 'PPPoE', 'preferred_date' => now()->subDays(5)->toDateString(), 'status' => 'rejected', 'rejection_reason' => 'Building lacks fiber duct permission.', 'reviewed_by' => $usersByRole['admin']->id, 'reviewed_at' => now()->subDays(4)],
        ];
        foreach ($requests as $req) {
            CustomerRequest::updateOrCreate(['request_number' => $req['request_number']], $req);
        }

        // Historical Invoices & Payments across last 4 months + current month
        $methods = ['cash', 'bkash', 'nagad', 'bank', 'rocket'];
        $invSeq = 1;
        $rcpSeq = 1;

        for ($m = 4; $m >= 0; $m--) {
            $monthDate = now()->subMonths($m);
            $billingMonth = $monthDate->format('Y-m');
            $periodStart = $monthDate->copy()->startOfMonth();
            $periodEnd = $monthDate->copy()->endOfMonth();

            foreach ($clients->where('is_waiver', false)->whereIn('status', ['active', 'inactive', 'suspended']) as $cIdx => $client) {
                if (Carbon::parse($client->installation_date)->gt($periodEnd)) {
                    continue;
                }
                $sub = $client->subscriptions()->first();
                if (! $sub) {
                    continue;
                }

                $invNumber = 'INV-'.str_replace('-', '', $billingMonth).'-'.str_pad((string) $invSeq++, 4, '0', STR_PAD_LEFT);
                $existing = Invoice::where('subscription_id', $sub->id)->where('billing_month', $billingMonth)->first();
                if ($existing) {
                    continue;
                }

                $amount = (float) $sub->agreed_price;
                $discount = ($cIdx % 7 === 0 && $amount > 600) ? 100.00 : 0.00;
                $total = $amount - $discount;

                // Past months mostly paid; current month mixed (paid, partial, unpaid, overdue)
                $paidAmount = 0.00;
                $status = 'unpaid';
                if ($m >= 2) {
                    $paidAmount = $total;
                    $status = 'paid';
                } elseif ($m === 1) {
                    if ($cIdx % 4 === 0) {
                        $paidAmount = round($total * 0.5, 2);
                        $status = 'partial';
                    } else {
                        $paidAmount = $total;
                        $status = 'paid';
                    }
                } else {
                    if ($cIdx % 3 === 0) {
                        $paidAmount = $total;
                        $status = 'paid';
                    } elseif ($cIdx % 3 === 1) {
                        $paidAmount = round($total * 0.5, 2);
                        $status = 'partial';
                    } else {
                        $paidAmount = 0;
                        $status = ($cIdx % 2 === 0) ? 'overdue' : 'unpaid';
                    }
                }

                $dueAmount = round($total - $paidAmount, 2);
                $dueDate = $m === 0 && $status === 'overdue'
                    ? now()->subDays(3)->toDateString()
                    : $periodStart->copy()->addDays(9)->toDateString();

                $invoice = Invoice::create([
                    'invoice_number' => $invNumber,
                    'client_id' => $client->id,
                    'subscription_id' => $sub->id,
                    'billing_month' => $billingMonth,
                    'billing_period_start' => $periodStart->toDateString(),
                    'billing_period_end' => $periodEnd->toDateString(),
                    'invoice_date' => $periodStart->toDateString(),
                    'due_date' => $dueDate,
                    'subtotal' => $amount,
                    'discount' => $discount,
                    'total_amount' => $total,
                    'paid_amount' => $paidAmount,
                    'due_amount' => $dueAmount,
                    'status' => $status,
                    'generated_by' => $usersByRole['accountant']->id,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'subscription',
                    'description' => ($client->package?->name ?? 'Internet Service')." ({$periodStart->format('M Y')})",
                    'quantity' => 1,
                    'unit_price' => $amount,
                    'total_price' => $amount,
                ]);

                if ($paidAmount > 0) {
                    $method = $methods[($cIdx + $m) % count($methods)];
                    $payDate = $m === 0 ? now()->subHours(($cIdx % 10) + 1) : $periodStart->copy()->addDays(4 + ($cIdx % 6))->setTime(14, 30);
                    Payment::create([
                        'receipt_number' => 'RCP-'.$monthDate->format('Ym').'-'.str_pad((string) $rcpSeq++, 4, '0', STR_PAD_LEFT),
                        'invoice_id' => $invoice->id,
                        'client_id' => $client->id,
                        'payment_method' => $method,
                        'transaction_id' => in_array($method, ['bkash', 'nagad', 'rocket', 'bank']) ? strtoupper($method).'-'.str_pad((string) (100000 + $rcpSeq), 6, '0', STR_PAD_LEFT) : null,
                        'amount' => $paidAmount,
                        'payment_date' => $payDate,
                        'received_by' => $usersByRole['accountant']->id,
                        'notes' => 'Monthly broadband bill collection',
                    ]);
                }
            }
        }

        // Support Categories & Tickets
        $categoriesData = [
            ['name' => 'No Internet / LOS Red', 'slug' => 'no-internet-los', 'description' => 'Fiber cut, ONU LOS blinking red, or zero connectivity.', 'sla_hours' => 4],
            ['name' => 'Slow Speed / High Ping', 'slug' => 'slow-speed-ping', 'description' => 'Bandwidth drop, packet loss, or gaming latency.', 'sla_hours' => 12],
            ['name' => 'Billing & Invoice Query', 'slug' => 'billing-query', 'description' => 'Invoice correction, payment confirmation, or package upgrade.', 'sla_hours' => 24],
            ['name' => 'Router / Wi-Fi Setup', 'slug' => 'router-wifi-setup', 'description' => 'PPPoE configuration or router password change.', 'sla_hours' => 12],
        ];
        $categories = collect($categoriesData)->map(fn ($c) => SupportCategory::updateOrCreate(['slug' => $c['slug']], $c));

        $ticketsData = [
            ['number' => 'TKT-2026-001', 'client' => $clients[0], 'cat' => $categories[1], 'emp' => $employees[4], 'subject' => 'High ping during evening hours on gaming servers', 'desc' => 'Getting 140ms latency to Singapore servers after 8 PM.', 'priority' => 'high', 'status' => 'in_progress'],
            ['number' => 'TKT-2026-002', 'client' => $clients[1], 'cat' => $categories[0], 'emp' => $employees[5], 'subject' => 'ONU showing red LOS light since morning', 'desc' => 'No internet connectivity at Flat 4B, Mirpur-11.', 'priority' => 'urgent', 'status' => 'open'],
            ['number' => 'TKT-2026-003', 'client' => $clients[2], 'cat' => $categories[2], 'emp' => $employees[3], 'subject' => 'Need VAT invoice copy for office reimbursement', 'desc' => 'Please share official PDF invoice for this month.', 'priority' => 'low', 'status' => 'resolved'],
            ['number' => 'TKT-2026-004', 'client' => $clients[0], 'cat' => $categories[3], 'emp' => $employees[4], 'subject' => 'Request to change Wi-Fi router PPPoE password', 'desc' => 'Bought a new dual-band TP-Link router and need PPPoE sync.', 'priority' => 'medium', 'status' => 'closed'],
        ];

        foreach ($ticketsData as $td) {
            $ticket = SupportTicket::updateOrCreate(
                ['ticket_number' => $td['number']],
                [
                    'client_id' => $td['client']->id,
                    'category_id' => $td['cat']->id,
                    'assigned_to' => $td['emp']->id,
                    'created_by' => $td['client']->user_id ?? $usersByRole['support_staff']->id,
                    'subject' => $td['subject'],
                    'description' => $td['desc'],
                    'priority' => $td['priority'],
                    'status' => $td['status'],
                    'resolved_at' => in_array($td['status'], ['resolved', 'closed']) ? now()->subDays(1) : null,
                    'closed_at' => $td['status'] === 'closed' ? now()->subHours(12) : null,
                ]
            );

            if ($ticket->replies()->count() === 0) {
                TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $usersByRole['support_staff']->id,
                    'message' => 'Ticket received and assigned to our technical team for investigation.',
                    'is_internal_note' => false,
                ]);
            }
        }

        // Employee Leaves & Tasks
        if (EmployeeLeave::count() === 0) {
            EmployeeLeave::create([
                'employee_id' => $employees[4]->id,
                'leave_type' => 'casual',
                'start_date' => now()->addDays(4)->toDateString(),
                'end_date' => now()->addDays(5)->toDateString(),
                'days' => 2,
                'reason' => 'Family program outside Dhaka',
                'status' => 'pending',
            ]);
        }
        if (EmployeeTask::count() === 0) {
            EmployeeTask::create([
                'employee_id' => $employees[4]->id,
                'client_id' => $clients[1]->id,
                'assigned_by' => $usersByRole['admin']->id,
                'title' => 'Inspect fiber splice box at Mirpur-11 Road 5',
                'description' => 'Check optical power level (-dBm) for ISP-1002.',
                'priority' => 'high',
                'due_date' => now()->addDay()->toDateString(),
                'status' => 'in_progress',
            ]);
            EmployeeTask::create([
                'employee_id' => $employees[5]->id,
                'client_id' => $clients[10]->id,
                'assigned_by' => $usersByRole['admin']->id,
                'title' => 'New ONU activation at Kazipara',
                'description' => 'Complete fiber drop and test 40 Mbps throughput.',
                'priority' => 'medium',
                'due_date' => now()->addDays(2)->toDateString(),
                'status' => 'pending',
            ]);
        }

        // Initial MikroTik setup note (skip unreachable live socket calls during seed)
        if ($servers->first() && $servers->first()->mode === 'demo' && $servers->first()->backups()->count() === 0) {
            $mikrotik = app(MikroTikService::class);
            $mikrotik->testConnection($servers[0], $usersByRole['admin']);
            $mikrotik->createBackup($servers[0], $usersByRole['admin']);
        }

        // Notifications
        if ($usersByRole['admin']->appNotifications()->count() === 0) {
            ActivityLogger::notify($usersByRole['admin'], 'New Connection Requests', '2 pending customer connection requests awaiting review.', 'info', route('requests.index'));
            ActivityLogger::notify($usersByRole['super_admin'], 'System Ready', 'Smart ISP Management System initialized with demo data.', 'success', route('dashboard'));
            if ($clients->first()?->user) {
                ActivityLogger::notify($clients->first()->user, 'Welcome to Smart ISP Portal', 'You can now view your subscription, download PDF invoices, and open support tickets.', 'info', route('portal.dashboard'));
            }
        }
    }
}
