<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CustomerRequest;
use App\Models\Employee;
use App\Models\EmployeeTask;
use App\Models\Invoice;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Server;
use App\Models\Subscription;
use App\Models\SupportCategory;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\BillingService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmartIspTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    protected function createStaffUser(string $roleName, string $username): User
    {
        $role = Role::where('name', $roleName)->firstOrFail();

        return User::create([
            'role_id' => $role->id,
            'name' => ucfirst($roleName).' User',
            'username' => $username,
            'email' => $username.'@smartisp.test',
            'phone' => '01700000001',
            'status' => 'active',
            'password' => Hash::make('Secret@123'),
        ]);
    }

    protected function createCustomerWithClient(string $username, string $cid): array
    {
        $role = Role::where('name', 'customer')->firstOrFail();
        $user = User::create([
            'role_id' => $role->id,
            'name' => 'Client '.$cid,
            'username' => $username,
            'email' => $username.'@client.test',
            'phone' => '01800000001',
            'status' => 'active',
            'password' => Hash::make('Secret@123'),
        ]);

        $pkg = Package::first() ?? Package::create([
            'code' => 'PKG-TEST-20',
            'name' => 'Test 20M',
            'download_speed_mbps' => 20,
            'upload_speed_mbps' => 20,
            'monthly_price' => 800,
            'installation_fee' => 500,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        $client = Client::create([
            'user_id' => $user->id,
            'package_id' => $pkg->id,
            'customer_id' => $cid,
            'name' => 'Client '.$cid,
            'phone' => '01800000001',
            'address' => 'Mirpur-10, Dhaka',
            'area' => 'Mirpur',
            'connection_type' => 'PPPoE',
            'pppoe_username' => strtolower($cid).'_pppoe',
            'monthly_fee' => 800,
            'status' => 'active',
        ]);

        $sub = Subscription::create([
            'client_id' => $client->id,
            'package_id' => $pkg->id,
            'start_date' => now()->toDateString(),
            'expiry_date' => now()->addDays(30)->toDateString(),
            'billing_cycle' => 'monthly',
            'agreed_price' => 800,
            'status' => 'active',
        ]);

        return [$user, $client, $pkg, $sub];
    }

    public function test_login_and_logout_workflows(): void
    {
        $admin = $this->createStaffUser('admin', 'admin1');

        $this->post('/login', ['login' => 'admin1', 'password' => 'wrongpass'])
            ->assertSessionHasErrors('login');
        $this->assertGuest();

        $this->post('/login', ['login' => 'admin1', 'password' => 'Secret@123'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($admin);

        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_role_based_access_control_enforced_on_backend(): void
    {
        $accountant = $this->createStaffUser('accountant', 'acc1');
        $support = $this->createStaffUser('support_staff', 'sup1');
        [$custUser] = $this->createCustomerWithClient('cust1', 'ISP-9001');

        // Customer cannot access any staff endpoints
        $this->actingAs($custUser)->get('/dashboard')->assertForbidden();
        $this->actingAs($custUser)->get('/clients')->assertForbidden();
        $this->actingAs($custUser)->get('/billing')->assertForbidden();
        $this->actingAs($custUser)->get('/mikrotik')->assertForbidden();
        $this->actingAs($custUser)->get('/system/roles')->assertForbidden();

        // Accountant can view billing, cannot manage MikroTik or roles
        $this->actingAs($accountant)->get('/billing')->assertOk();
        $this->actingAs($accountant)->post('/mikrotik/servers', [])->assertForbidden();
        $this->actingAs($accountant)->get('/system/roles')->assertForbidden();

        // Support staff can view tickets, cannot record payments
        $this->actingAs($support)->get('/support')->assertOk();
        $this->actingAs($support)->post('/billing/payments', [])->assertForbidden();
    }

    public function test_client_creation_editing_and_duplicate_prevention(): void
    {
        $admin = $this->createStaffUser('admin', 'admin2');
        $pkg = Package::create([
            'code' => 'PKG-30M',
            'name' => 'Home 30M',
            'download_speed_mbps' => 30,
            'upload_speed_mbps' => 30,
            'monthly_price' => 1000,
            'installation_fee' => 500,
            'validity_days' => 30,
            'status' => 'active',
        ]);

        $this->actingAs($admin)->post('/clients', [
            'customer_id' => 'ISP-5001',
            'name' => 'Karim Uddin',
            'phone' => '01711112222',
            'address' => 'Uttara Sector 7',
            'area' => 'Uttara',
            'package_id' => $pkg->id,
            'connection_type' => 'PPPoE',
            'pppoe_username' => 'karim_5001',
            'monthly_fee' => 1000,
            'status' => 'active',
        ])->assertRedirect();

        $client = Client::where('customer_id', 'ISP-5001')->firstOrFail();

        // Duplicate customer_id & pppoe_username rejected
        $this->actingAs($admin)->post('/clients', [
            'customer_id' => 'ISP-5001',
            'name' => 'Duplicate',
            'phone' => '01711112223',
            'address' => 'Mirpur',
            'area' => 'Mirpur',
            'connection_type' => 'PPPoE',
            'pppoe_username' => 'karim_5001',
            'status' => 'active',
        ])->assertSessionHasErrors(['customer_id', 'pppoe_username']);

        // Update client
        $this->actingAs($admin)->put("/clients/{$client->id}", [
            'customer_id' => 'ISP-5001',
            'name' => 'Karim Uddin Updated',
            'phone' => '01711112222',
            'address' => 'Uttara Sector 9',
            'area' => 'Uttara',
            'package_id' => $pkg->id,
            'connection_type' => 'PPPoE',
            'pppoe_username' => 'karim_5001',
            'monthly_fee' => 1000,
            'status' => 'active',
        ])->assertRedirect();

        $this->assertDatabaseHas('clients', ['id' => $client->id, 'name' => 'Karim Uddin Updated']);
    }

    public function test_package_price_change_preserves_historical_invoice_and_billing_calculations(): void
    {
        $admin = $this->createStaffUser('admin', 'admin3');
        $accountant = $this->createStaffUser('accountant', 'acc3');
        [, $client, $pkg] = $this->createCustomerWithClient('cust3', 'ISP-9003');

        $month = now()->format('Y-m');
        $billingService = app(BillingService::class);
        $res = $billingService->generateMonthlyInvoices($month, $client->id, $accountant);
        $this->assertEquals(1, $res['created']);

        // Running again skips duplicate
        $res2 = $billingService->generateMonthlyInvoices($month, $client->id, $accountant);
        $this->assertEquals(0, $res2['created']);
        $this->assertEquals(1, $res2['skipped']);

        $invoice = Invoice::where('client_id', $client->id)->firstOrFail();
        $this->assertEquals(800.00, (float) $invoice->total_amount);

        // Admin raises package price to 1200; historical invoice stays 800
        $this->actingAs($admin)->put("/packages/{$pkg->id}", [
            'code' => $pkg->code,
            'name' => $pkg->name,
            'download_speed_mbps' => 25,
            'upload_speed_mbps' => 25,
            'monthly_price' => 1200,
            'installation_fee' => 500,
            'validity_days' => 30,
            'status' => 'active',
        ])->assertRedirect();

        $this->assertEquals(800.00, (float) $invoice->fresh()->total_amount);

        // Partial payment of 300
        $this->actingAs($accountant)->post('/billing/payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH-TEST-001',
            'amount' => 300,
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(300.00, (float) $invoice->paid_amount);
        $this->assertEquals(500.00, (float) $invoice->due_amount);
        $this->assertEquals('partial', $invoice->status);

        // Overpayment rejected
        $this->actingAs($accountant)->post('/billing/payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'cash',
            'amount' => 600,
        ])->assertSessionHas('error');

        // Duplicate transaction ID rejected
        $this->actingAs($accountant)->post('/billing/payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'bkash',
            'transaction_id' => 'BKASH-TEST-001',
            'amount' => 500,
        ])->assertSessionHasErrors('transaction_id');

        // Remaining payment settles invoice
        $this->actingAs($accountant)->post('/billing/payments', [
            'invoice_id' => $invoice->id,
            'payment_method' => 'cash',
            'amount' => 500,
        ])->assertRedirect();

        $invoice->refresh();
        $this->assertEquals(800.00, (float) $invoice->paid_amount);
        $this->assertEquals(0.00, (float) $invoice->due_amount);
        $this->assertEquals('paid', $invoice->status);
    }

    public function test_customer_portal_isolation_and_ticket_workflow(): void
    {
        $support = $this->createStaffUser('support_staff', 'sup2');
        [$userA, $clientA] = $this->createCustomerWithClient('custa', 'ISP-9010');
        [$userB, $clientB] = $this->createCustomerWithClient('custb', 'ISP-9011');

        $billingService = app(BillingService::class);
        $billingService->generateMonthlyInvoices(now()->format('Y-m'));

        $invoiceB = Invoice::where('client_id', $clientB->id)->firstOrFail();
        $paymentB = $billingService->recordPayment($invoiceB, [
            'payment_method' => 'cash',
            'amount' => 800,
        ], $support);

        $cat = SupportCategory::create([
            'name' => 'Connectivity',
            'slug' => 'connectivity',
            'sla_hours' => 4,
            'is_active' => true,
        ]);

        // Customer B creates ticket
        $this->actingAs($userB)->post('/portal/tickets', [
            'category_id' => $cat->id,
            'priority' => 'high',
            'subject' => 'Line down in Uttara',
            'description' => 'Red LOS blinking',
        ])->assertRedirect();

        $ticketB = SupportTicket::where('client_id', $clientB->id)->firstOrFail();

        // Customer A MUST NOT view Customer B's invoice, PDF, payment receipt, or ticket
        $this->actingAs($userA)->get("/portal/invoices/{$invoiceB->id}")->assertForbidden();
        $this->actingAs($userA)->get("/portal/invoices/{$invoiceB->id}/pdf")->assertForbidden();
        $this->actingAs($userA)->get("/portal/payments/{$paymentB->id}/receipt")->assertForbidden();
        $this->actingAs($userA)->get("/portal/tickets/{$ticketB->id}")->assertForbidden();
        $this->actingAs($userA)->post("/portal/tickets/{$ticketB->id}/reply", ['message' => 'hack'])->assertForbidden();

        // Support staff replies and resolves Customer B's ticket
        $this->actingAs($support)->post("/support/{$ticketB->id}/reply", [
            'message' => 'Fiber spliced and signal restored.',
            'status' => 'resolved',
        ])->assertRedirect();

        $this->assertEquals('resolved', $ticketB->fresh()->status);
        $this->assertDatabaseHas('ticket_replies', [
            'ticket_id' => $ticketB->id,
            'status_changed_to' => 'resolved',
        ]);
    }

    public function test_mikrotik_demo_mode_never_exposes_credentials(): void
    {
        $admin = $this->createStaffUser('admin', 'admin_mt');
        $server = Server::create([
            'name' => 'Demo-CCR',
            'host' => '10.0.0.1',
            'api_port' => 8728,
            'username_encrypted' => 'super_secret_router_user',
            'password_encrypted' => 'super_secret_router_pass',
            'routeros_version' => 'v7.14',
            'timeout_seconds' => 5,
            'mode' => 'demo',
            'is_enabled' => true,
            'connection_status' => 'demo',
        ]);

        $response = $this->actingAs($admin)->get('/mikrotik');
        $response->assertOk();
        $response->assertDontSee('super_secret_router_user');
        $response->assertDontSee('super_secret_router_pass');

        $this->actingAs($admin)->post("/mikrotik/servers/{$server->id}/test")->assertSessionHas('success');
        $this->assertDatabaseHas('router_operation_logs', [
            'server_id' => $server->id,
            'operation' => 'test_connection',
            'mode' => 'demo',
            'result' => 'success',
        ]);
    }

    public function test_all_primary_staff_and_portal_pages_render_without_errors(): void
    {
        $this->seed(DemoDataSeeder::class);

        $superAdmin = User::where('username', 'superadmin')->firstOrFail();
        $customerUser = User::where('username', 'customer')->firstOrFail();

        $staffRoutes = [
            '/dashboard',
            '/requests',
            '/requests/create',
            '/clients',
            '/clients/create',
            '/clients/left',
            '/packages',
            '/packages/create',
            '/subscriptions',
            '/subscriptions/create',
            '/billing',
            '/billing/payments',
            '/mikrotik',
            '/mikrotik/connections',
            '/mikrotik/backups',
            '/mikrotik/import',
            '/mikrotik/bulk-import',
            '/mikrotik/logs',
            '/support',
            '/support/categories',
            '/support/history',
            '/employees',
            '/employees/leaves',
            '/employees/tasks',
            '/pops',
            '/pops/network-diagram',
            '/reports',
            '/system/roles',
            '/system/logs',
            '/system/settings',
            '/notifications',
            '/profile',
        ];

        foreach ($staffRoutes as $uri) {
            $this->actingAs($superAdmin)->get($uri)->assertOk();
        }

        $invoice = Invoice::where('client_id', $customerUser->client->id)->firstOrFail();
        $this->actingAs($superAdmin)->get("/billing/invoices/{$invoice->id}/pdf")->assertOk();

        $portalRoutes = [
            '/portal',
            '/portal/profile',
            '/portal/package',
            '/portal/invoices',
            "/portal/invoices/{$invoice->id}",
            "/portal/invoices/{$invoice->id}/pdf",
            '/portal/payments',
            '/portal/tickets',
        ];

        foreach ($portalRoutes as $uri) {
            $this->actingAs($customerUser)->get($uri)->assertOk();
        }
    }

    public function test_customer_request_approval_and_rejection_workflow(): void
    {
        $admin = $this->createStaffUser('admin', 'admin_req');
        $pkg = Package::factory()->create(['monthly_price' => 900]);
        $pop = Pop::factory()->create();

        $this->actingAs($admin)->get('/requests/create')->assertOk();

        $this->actingAs($admin)->post('/requests', [
            'name' => 'Rahim Applicant',
            'phone' => '01722334455',
            'address' => 'Road 8, Mirpur',
            'area' => 'Mirpur',
            'pop_id' => $pop->id,
            'package_id' => $pkg->id,
            'connection_type' => 'PPPoE',
        ])->assertRedirect(route('requests.index'));

        $req = CustomerRequest::where('name', 'Rahim Applicant')->firstOrFail();
        $this->assertEquals('pending', $req->status);

        $this->actingAs($admin)->post("/requests/{$req->id}/approve", [
            'package_id' => $pkg->id,
            'pop_id' => $pop->id,
            'pppoe_username' => 'rahim_mirpur',
            'create_portal_account' => 1,
        ])->assertRedirect();

        $req->refresh();
        $this->assertEquals('approved', $req->status);
        $this->assertNotNull($req->converted_client_id);
        $this->assertDatabaseHas('clients', ['id' => $req->converted_client_id, 'pppoe_username' => 'rahim_mirpur']);

        // Second request rejected
        $req2 = CustomerRequest::create([
            'request_number' => 'REQ-TEST-002',
            'name' => 'Blocked Area',
            'phone' => '01722334499',
            'address' => 'Remote Zone',
            'area' => 'Outskirt',
            'connection_type' => 'PPPoE',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->post("/requests/{$req2->id}/reject", [
            'rejection_reason' => 'Outside fiber coverage',
        ])->assertRedirect();

        $this->assertEquals('rejected', $req2->fresh()->status);
    }

    public function test_package_search_and_status_filter_respects_boolean_grouping(): void
    {
        $admin = $this->createStaffUser('admin', 'admin_pkg');
        Package::factory()->create(['name' => 'Alpha Fiber', 'code' => 'ALP-1', 'status' => 'active']);
        Package::factory()->create(['name' => 'Alpha Legacy', 'code' => 'ALP-2', 'status' => 'inactive']);

        $response = $this->actingAs($admin)->get('/packages?search=Alpha&status=active');
        $response->assertOk();
        $response->assertSee('Alpha Fiber');
        $response->assertDontSee('Alpha Legacy');
    }

    public function test_subscription_upgrade_and_downgrade_tracks_history(): void
    {
        $admin = $this->createStaffUser('admin', 'admin_sub');
        [, $client, $basePkg, $baseSub] = $this->createCustomerWithClient('subcust', 'ISP-9050');
        $proPkg = Package::factory()->create(['name' => 'Pro 50M', 'monthly_price' => 1500]);
        $litePkg = Package::factory()->create(['name' => 'Lite 10M', 'monthly_price' => 500]);

        // Upgrade
        $this->actingAs($admin)->post('/subscriptions', [
            'client_id' => $client->id,
            'package_id' => $proPkg->id,
            'start_date' => now()->toDateString(),
            'billing_cycle' => 'monthly',
        ])->assertRedirect(route('subscriptions.index'));

        $this->assertEquals('upgraded', $baseSub->fresh()->status);
        $proSub = Subscription::where('client_id', $client->id)->where('package_id', $proPkg->id)->firstOrFail();
        $this->assertEquals('active', $proSub->status);

        // Downgrade
        $this->actingAs($admin)->post('/subscriptions', [
            'client_id' => $client->id,
            'package_id' => $litePkg->id,
            'start_date' => now()->toDateString(),
            'billing_cycle' => 'monthly',
        ])->assertRedirect(route('subscriptions.index'));

        $this->assertEquals('downgraded', $proSub->fresh()->status);
        $this->assertEquals(500.00, (float) $client->fresh()->monthly_fee);
    }

    public function test_technician_task_isolation_and_status_update(): void
    {
        $techUser1 = $this->createStaffUser('technician', 'tech_one');
        $techUser2 = $this->createStaffUser('technician', 'tech_two');
        $emp1 = Employee::create([
            'user_id' => $techUser1->id,
            'employee_code' => 'EMP-T1',
            'name' => 'Tech One',
            'phone' => '01700000011',
            'email' => 'tech1@smartisp.test',
            'department' => 'Network',
            'designation' => 'Technician',
            'salary' => 25000,
            'joining_date' => now()->toDateString(),
            'status' => 'active',
        ]);
        $emp2 = Employee::create([
            'user_id' => $techUser2->id,
            'employee_code' => 'EMP-T2',
            'name' => 'Tech Two',
            'phone' => '01700000012',
            'email' => 'tech2@smartisp.test',
            'department' => 'Network',
            'designation' => 'Technician',
            'salary' => 25000,
            'joining_date' => now()->toDateString(),
            'status' => 'active',
        ]);

        $task1 = EmployeeTask::create(['employee_id' => $emp1->id, 'title' => 'Splice Mirpur Fiber', 'priority' => 'high', 'status' => 'pending']);
        $task2 = EmployeeTask::create(['employee_id' => $emp2->id, 'title' => 'Replace Uttara ONU', 'priority' => 'medium', 'status' => 'pending']);

        $res = $this->actingAs($techUser1)->get('/employees/tasks');
        $res->assertOk()->assertSee('Splice Mirpur Fiber')->assertDontSee('Replace Uttara ONU');

        // Tech 1 cannot create tasks or update Tech 2's task
        $this->actingAs($techUser1)->post('/employees/tasks', ['employee_id' => $emp1->id, 'title' => 'X', 'priority' => 'low'])->assertForbidden();
        $this->actingAs($techUser1)->post("/employees/tasks/{$task2->id}/status", ['status' => 'completed'])->assertForbidden();

        // Tech 1 can update own task
        $this->actingAs($techUser1)->post("/employees/tasks/{$task1->id}/status", ['status' => 'completed'])->assertRedirect();
        $this->assertEquals('completed', $task1->fresh()->status);
    }

    public function test_password_reset_enforces_token_expiration(): void
    {
        $user = $this->createStaffUser('admin', 'reset_admin');

        DB::table('password_reset_tokens')->insert([
            'email' => $user->email,
            'token' => Hash::make('expired-token-123'),
            'created_at' => now()->subMinutes(65),
        ]);

        $this->post('/reset-password', [
            'token' => 'expired-token-123',
            'email' => $user->email,
            'password' => 'NewSecret@123',
            'password_confirmation' => 'NewSecret@123',
        ])->assertSessionHasErrors('email');

        // Fresh token succeeds
        DB::table('password_reset_tokens')->where('email', $user->email)->update([
            'token' => Hash::make('valid-token-456'),
            'created_at' => now(),
        ]);

        $this->post('/reset-password', [
            'token' => 'valid-token-456',
            'email' => $user->email,
            'password' => 'NewSecret@123',
            'password_confirmation' => 'NewSecret@123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('NewSecret@123', $user->fresh()->password));
    }

    public function test_pop_update_mikrotik_delete_and_bulk_csv_file_import(): void
    {
        $admin = $this->createStaffUser('admin', 'admin_ops');
        $pop = Pop::factory()->create(['name' => 'Old POP Name']);
        $pkg = Package::factory()->create();
        $server = Server::factory()->create(['pop_id' => $pop->id]);

        $this->actingAs($admin)->put("/pops/{$pop->id}", [
            'code' => $pop->code,
            'name' => 'Updated POP Name',
            'area' => $pop->area,
            'capacity_gbps' => 50,
            'status' => 'active',
        ])->assertRedirect();
        $this->assertEquals('Updated POP Name', $pop->fresh()->name);

        // Bulk CSV file upload import
        $csv = "Name,Phone,Area,PPPoE,Address\nBulk User One,01799001122,Mirpur,bulk_user_1,Mirpur 10\n";
        $file = UploadedFile::fake()->createWithContent('clients.csv', $csv);

        $this->actingAs($admin)->post('/mikrotik/bulk-import', [
            'package_id' => $pkg->id,
            'pop_id' => $pop->id,
            'server_id' => $server->id,
            'csv_file' => $file,
        ])->assertRedirect(route('clients.index'));

        $this->assertDatabaseHas('clients', ['pppoe_username' => 'bulk_user_1']);

        // Server cannot be deleted while clients are attached
        $this->actingAs($admin)->delete("/mikrotik/servers/{$server->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('servers', ['id' => $server->id]);

        // Unattached server can be deleted
        $emptyServer = Server::factory()->create(['pop_id' => $pop->id]);
        $this->actingAs($admin)->delete("/mikrotik/servers/{$emptyServer->id}")->assertRedirect(route('mikrotik.index'));
        $this->assertDatabaseMissing('servers', ['id' => $emptyServer->id]);
    }

    public function test_waiver_checkbox_can_be_unchecked_and_reports_handle_invalid_month(): void
    {
        $admin = $this->createStaffUser('admin', 'admin_fix');
        [, $client, $pkg] = $this->createCustomerWithClient('waiver_cust', 'ISP-9099');
        $client->update(['is_waiver' => true]);

        // Submitting update without is_waiver must clear is_waiver to false
        $this->actingAs($admin)->put("/clients/{$client->id}", [
            'customer_id' => $client->customer_id,
            'name' => $client->name,
            'phone' => $client->phone,
            'address' => $client->address,
            'area' => $client->area,
            'package_id' => $pkg->id,
            'connection_type' => 'PPPoE',
            'pppoe_username' => $client->pppoe_username,
            'monthly_fee' => 800,
            'status' => 'active',
        ])->assertRedirect();

        $this->assertFalse((bool) $client->fresh()->is_waiver);

        // Invalid month string on /reports falls back cleanly instead of throwing 500
        $this->actingAs($admin)->get('/reports?month=invalid-month')->assertOk();
    }

    public function test_client_show_edit_profiles_left_status_and_employee_search_work_cleanly(): void
    {
        $this->seed(DemoDataSeeder::class);
        $admin = User::where('username', 'superadmin')->firstOrFail();
        $client = Client::where('status', 'active')->firstOrFail();
        $server = Server::firstOrFail();

        $this->actingAs($admin)->get("/clients/{$client->id}")->assertOk()->assertSee($client->customer_id);
        $this->actingAs($admin)->get("/clients/{$client->id}/edit")->assertOk()->assertSee($client->name);
        $this->actingAs($admin)->get("/clients/servers/{$server->id}/profiles")->assertOk()->assertJsonStructure(['profiles']);
        $this->actingAs($admin)->get('/clients?status=waiver')->assertOk()->assertSee('Masud Rana');

        // Marking client as left archives instead of hard deleting
        $this->actingAs($admin)->delete("/clients/{$client->id}")->assertRedirect(route('clients.index'));
        $this->assertEquals('left', $client->fresh()->status);
        $this->actingAs($admin)->get('/clients/left')->assertOk()->assertSee($client->customer_id);

        // Employee search finds matching name without stray backslash
        $this->actingAs($admin)->get('/employees?search=Mahmudul')->assertOk()->assertSee('Mahmudul Hasan');

        // MikroTik edit page renders without exposing secret username in HTML
        $this->actingAs($admin)->get("/mikrotik/servers/{$server->id}/edit")
            ->assertOk()
            ->assertDontSee('api_admin_mirpur');
    }

    public function test_pop_login_permissions_percentage_tariff_and_online_monitoring(): void
    {
        $this->seed(DemoDataSeeder::class);

        $superAdmin = User::where('username', 'superadmin')->firstOrFail();
        $mirpurPop = Pop::where('code', 'POP-DHK-01')->firstOrFail();
        $uttaraPop = Pop::where('code', 'POP-DHK-02')->firstOrFail();
        $mirpurUser = $mirpurPop->user()->firstOrFail();
        $uttaraUser = $uttaraPop->user()->firstOrFail();

        // 1. Navbar shows Online Client Monitoring instead of DEMO MODE
        $this->actingAs($superAdmin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Online Client Monitoring')
            ->assertDontSee('MikroTik: DEMO MODE');

        // 2. Online Client Monitoring lists all online users across servers
        $this->actingAs($superAdmin)->get('/mikrotik/connections')
            ->assertOk()
            ->assertSee('Online Client Monitoring')
            ->assertSee('Tariq Mahmud')
            ->assertSee('Ariful Islam');

        // 3. Admin can impersonate / log into POP user from POP List and return to Admin
        $this->actingAs($superAdmin)->post("/pops/{$mirpurPop->id}/login-as")
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($mirpurUser);

        $this->post('/pops/leave-impersonation')
            ->assertRedirect(route('pops.index', ['tab' => 'pop-list']));
        $this->assertAuthenticatedAs($superAdmin);

        // 4. Partial POP permissions enforced: mirpurUser has CLIENT, BILLING, MONITORING, CLIENT SUPPORT, FUND HISTORY (NOT EMPLOYEE or REPORT or CONFIGURATION)
        $this->actingAs($mirpurUser)->get('/dashboard')->assertOk()->assertSee('Mirpur-10 Core POP');
        $this->actingAs($mirpurUser)->get('/clients')->assertOk()->assertSee('Tariq Mahmud')->assertDontSee('Ariful Islam');
        $this->actingAs($mirpurUser)->get('/billing')->assertOk();
        $this->actingAs($mirpurUser)->get('/mikrotik/connections')->assertOk()->assertSee('Tariq Mahmud')->assertDontSee('Ariful Islam');
        $this->actingAs($mirpurUser)->get('/employees')->assertForbidden();
        $this->actingAs($mirpurUser)->get('/reports')->assertForbidden();
        $this->actingAs($mirpurUser)->get('/packages')->assertForbidden();

        // Cross-POP isolation: Mirpur POP cannot view Uttara POP's client
        $uttaraClient = Client::where('pop_id', $uttaraPop->id)->firstOrFail();
        $this->actingAs($mirpurUser)->get("/clients/{$uttaraClient->id}")->assertForbidden();

        // 5. Full Permission POP user (uttaraUser) can access all Configuration tabs, Package Buying/SellingRate, and modules scoped to Uttara POP
        $this->actingAs($uttaraUser)->get('/employees')->assertOk();
        $this->actingAs($uttaraUser)->get('/reports')->assertOk();
        $this->actingAs($uttaraUser)->get('/packages')
            ->assertOk()
            ->assertSee('BuyingRate')
            ->assertSee('SellingRate')
            ->assertSee('500'); // CHAHAT BuyingRate for Starter 15 Mbps is 500 (base SellingRate 600)

        foreach (['zone', 'district', 'upazila', 'department', 'designation', 'sub-zone', 'box', 'device'] as $cfgTab) {
            $this->actingAs($uttaraUser)->get('/system/settings?tab='.$cfgTab)->assertOk();
        }
        $this->actingAs($uttaraUser)->put('/system/settings', [
            'config_tab' => 'device',
            'list_action' => 'add',
            'item_name' => 'OLT Fiber Terminal',
            'item_code' => 'OLT-1',
            'item_status' => 'Active',
        ])->assertRedirect();

        // POP user can edit ONLY SellingRate (cannot alter BuyingRate)
        $starterPkg = Package::where('code', 'PKG-15M')->firstOrFail(); // CHAHAT BuyingRate = 500
        $this->actingAs($uttaraUser)->put("/packages/{$starterPkg->id}/selling-rate", [
            'selling_rate' => 650,
        ])->assertRedirect(route('packages.index'));
        $this->actingAs($uttaraUser)->get('/packages')->assertOk()->assertSee('650')->assertSee('500');

        // 6. BuyingRate vs SellingRate billing: customer billed SellingRate (600), Prepaid POP wallet deducted BuyingRate (500)
        $startBalance = (float) $mirpurPop->wallet_balance; // 5000
        $mirpurClient = Client::where('pop_id', $mirpurPop->id)->firstOrFail();

        $this->actingAs($mirpurUser)->post('/subscriptions', [
            'client_id' => $mirpurClient->id,
            'package_id' => $starterPkg->id,
            'start_date' => now()->toDateString(),
            'billing_cycle' => 'monthly',
        ])->assertRedirect(route('subscriptions.index'));

        $mirpurClient->refresh();
        $mirpurPop->refresh();
        $this->assertEquals(600.00, (float) $mirpurClient->monthly_fee);
        // Exact CHAHAT Tariff BuyingRate 500 deducted from 5000 => 4500.00
        $this->assertEquals($startBalance - 500.00, (float) $mirpurPop->wallet_balance);

        // 6b. POP user can export MikroTik secrets to Client List and add a New Line without optional profile/employee blocking
        $mirpurServer = Server::where('pop_id', $mirpurPop->id)->first() ?? Server::firstOrFail();
        \App\Models\Setting::updateOrCreate(
            ['key' => "mikrotik_synced_secrets_{$mirpurServer->id}"],
            ['group' => 'mikrotik', 'value' => json_encode([['username' => 'pop_exported_u1', 'password' => 'Pass123', 'profile' => '15M-Standard', 'service' => 'pppoe', 'disabled' => false]])]
        );
        $this->actingAs($mirpurUser)->get('/mikrotik/import')->assertOk()->assertSee('Export Mikrotik Clients');
        $this->actingAs($mirpurUser)->post('/mikrotik/import', [
            'server_id' => $mirpurServer->id,
            'package_id' => $starterPkg->id,
            'selected' => ['pop_exported_u1'],
        ])->assertRedirect(route('clients.index'));
        $this->assertDatabaseHas('clients', ['pppoe_username' => 'pop_exported_u1', 'pop_id' => $mirpurPop->id, 'mac_address' => null]);

        // Add New Client (New Line) as POP user without profile/employee blocking
        $this->actingAs($mirpurUser)->get('/clients/create')->assertOk();
        $this->actingAs($mirpurUser)->post('/clients', [
            'name' => 'POP New Line Client',
            'phone' => '01711223344',
            'area' => 'Mirpur',
            'address' => 'Mirpur Block C',
            'server_id' => $mirpurServer->id,
            'package_id' => $starterPkg->id,
            'connection_type' => 'Optical Fiber',
            'protocol' => 'PPPoE',
            'status' => 'active',
            'pppoe_username' => 'pop_new_line_1',
            'pppoe_password' => 'Pass@999',
        ])->assertRedirect(route('clients.index'));
        $this->assertDatabaseHas('clients', ['pppoe_username' => 'pop_new_line_1', 'pop_id' => $mirpurPop->id, 'is_online' => 0, 'mac_address' => null]);

        // 7. Locking a POP blocks its user login
        $this->actingAs($superAdmin)->post("/pops/{$mirpurPop->id}/toggle-flag", ['flag' => 'is_locked'])->assertRedirect();
        $this->assertTrue((bool) $mirpurPop->fresh()->is_locked);
        $this->actingAs($superAdmin)->post("/pops/{$mirpurPop->id}/login-as")->assertSessionHas('error');

        // 8. Admin can add POP with new Screenshot-B fields (without Percentage), and POP login auto-recovers even if role wasn't seeded
        $this->actingAs($superAdmin)->post('/pops', [
            'contact_person' => 'Bony Amin',
            'email' => 'bony.new@example.com',
            'phone' => '01756272363',
            'phone_secondary' => '01811223344',
            'nid_number' => '1990123456789',
            'district' => 'DHAKA',
            'upazila' => 'Mirpur',
            'area' => 'DARUSALAM',
            'pop_prefix' => 'BN1',
            'set_prefix_in_username' => '1',
            'pop_type' => 'Prepaid',
            'min_recharge' => 5,
            'min_balance' => 100,
            'can_disable_clients' => '1',
            'address' => 'Mirpur 10',
            'name' => 'Bony POP',
            'tariff_name' => 'CHAHAT',
            'pop_username' => 'bony_pop',
            'pop_password' => 'Secret@123',
            'pop_password_confirmation' => 'Secret@123',
        ])->assertRedirect(route('pops.index', ['tab' => 'pop-list']));
        $this->assertDatabaseHas('pops', ['name' => 'Bony POP', 'tariff_name' => 'CHAHAT', 'set_prefix_in_username' => 1]);

        $bonyPop = Pop::where('name', 'Bony POP')->firstOrFail();
        $this->actingAs($superAdmin)->post("/pops/{$bonyPop->id}/login-as")
            ->assertRedirect(route('dashboard'));
        $this->post('/pops/leave-impersonation')->assertRedirect();

        // 9. New client does NOT get a fake MAC or online status until PPPoE actually connects
        $server = Server::firstOrFail();
        $this->actingAs($superAdmin)->post('/clients', [
            'name' => 'Pending PPPoE User',
            'phone' => '01799887766',
            'area' => 'Mirpur',
            'address' => 'Mirpur 2',
            'server_id' => $server->id,
            'pop_id' => $mirpurPop->id,
            'package_id' => $starterPkg->id,
            'connection_type' => 'Optical Fiber',
            'protocol' => 'PPPoE',
            'box' => 'TJ-Box-01',
            'status' => 'active',
            'pppoe_username' => 'pending_pppoe_user',
            'pppoe_password' => 'Pass@1234',
        ])->assertRedirect(route('clients.index'));

        $pendingClient = Client::where('pppoe_username', 'pending_pppoe_user')->firstOrFail();
        $this->assertFalse((bool) $pendingClient->is_online);
        $this->assertNull($pendingClient->mac_address);

        // When MikroTik reports active PPPoE session, app marks user online with real caller-id MAC
        app(\App\Services\MikroTikService::class)->applyLiveSessionsToClients($server, [
            ['name' => 'pending_pppoe_user', 'address' => '10.67.0.99', 'caller_id' => 'AA:BB:CC:11:22:33', 'uptime' => '0d:01h:15m:00s'],
        ]);
        $pendingClient->refresh();
        $this->assertTrue((bool) $pendingClient->is_online);
        $this->assertEquals('AA:BB:CC:11:22:33', $pendingClient->mac_address);

        // 10. Online Client Monitoring matches screenshot columns & Service/Status dropdown filters work
        $this->actingAs($superAdmin)->get('/mikrotik/connections?monitor_status=connected&service=pppoe&box=TJ-Box-01')
            ->assertOk()
            ->assertSee('Client Code')
            ->assertSee('Server Name')
            ->assertSee('Connected')
            ->assertSee('10.67.0.99')
            ->assertSee('pending_pppoe_user')
            ->assertSee('AA:BB:CC:11:22:33');

        $this->actingAs($superAdmin)->get('/mikrotik/connections?monitor_status=disconnected')
            ->assertOk()
            ->assertSee('Disconnected')
            ->assertDontSee('pending_pppoe_user');

        // 11. MikroTik Server form includes clean 4-option RouterOS version selector (6.43 or older, 6.43 to 6.49, 7.0, 7.0+)
        $this->actingAs($superAdmin)->get('/mikrotik')
            ->assertOk()
            ->assertSee('Version 6.43 or older')
            ->assertSee('Version 6.43 to 6.49')
            ->assertSee('Version 7.0')
            ->assertSee('Version 7.0+ (7.1 - Latest)');
    }

    public function test_system_app_users_roles_permissions_portal_menus_and_setups(): void
    {
        $this->seed(DemoDataSeeder::class);
        $superAdmin = User::where('username', 'superadmin')->firstOrFail();

        // 1. All 4 App Users tabs render HTTP 200
        foreach (['users', 'roles', 'permissions', 'portal-menus'] as $tab) {
            $this->actingAs($superAdmin)->get("/system/app-users?tab={$tab}")->assertOk();
        }

        // 2. Create custom Role and assign specific app modules
        $this->actingAs($superAdmin)->post('/system/roles', [
            'display_name' => 'Support and Bill',
            'description' => 'Scoped billing and client support team',
        ])->assertRedirect(route('system.appUsers', ['tab' => 'roles']));

        $customRole = Role::where('display_name', 'Support and Bill')->firstOrFail();
        $permIds = \App\Models\Permission::whereIn('key', ['dashboard.view', 'clients.view', 'invoices.view'])->pluck('id')->all();

        $this->actingAs($superAdmin)->put("/system/roles/{$customRole->id}/permissions", [
            'permissions' => $permIds,
        ])->assertRedirect();

        // 3. Create App User linked to an employee under the custom role
        $emp = Employee::firstOrFail();
        $this->actingAs($superAdmin)->post('/system/app-users', [
            'name' => 'Belal Operator',
            'username' => 'mdbelal',
            'password' => 'Secret@123',
            'role_id' => $customRole->id,
            'employee_id' => $emp->id,
            'status' => 'active',
        ])->assertRedirect(route('system.appUsers', ['tab' => 'users']));

        $belal = User::where('username', 'mdbelal')->firstOrFail();

        // 4. Scoped user sees & accesses ONLY assigned role modules
        $this->actingAs($belal)->get('/dashboard')
            ->assertOk()
            ->assertSee('Client List')
            ->assertSee('Billing List')
            ->assertDontSee('Company SetUp');
        $this->actingAs($belal)->get('/clients')->assertOk();
        $this->actingAs($belal)->get('/billing')->assertOk();
        $this->actingAs($belal)->get('/employees')->assertForbidden();
        $this->actingAs($belal)->get('/system/settings')->assertForbidden();

        // Filter App Users by Role & toggle Active/InActive
        $this->actingAs($superAdmin)->get("/system/app-users?tab=users&role_id={$customRole->id}")
            ->assertOk()
            ->assertSee('mdbelal')
            ->assertSee('Support and Bill');

        $this->actingAs($superAdmin)->post("/system/app-users/{$belal->id}/toggle")->assertRedirect();
        $this->assertEquals('inactive', $belal->fresh()->status);

        // 5. Client Portal Menus setting toggles portal navigation items live
        $this->actingAs($superAdmin)->put('/system/portal-menus', [
            'portal_menus' => ['dashboard', 'invoices'],
        ])->assertRedirect(route('system.appUsers', ['tab' => 'portal-menus']));

        [$custUser] = $this->createCustomerWithClient('portal_chk', 'ISP-9955');
        $this->actingAs($custUser)->get('/portal')
            ->assertOk()
            ->assertSee('<span>My Invoices</span>', false)
            ->assertDontSee('<span>Support Tickets</span>', false);

        // 6. Company SetUp, Payment Gateways, EMail SetUp, and System SetUp save cleanly
        foreach (['company-setup', 'payment-gateways', 'email-setup', 'system-setup'] as $sTab) {
            $this->actingAs($superAdmin)->get("/system/settings?tab={$sTab}")->assertOk();
        }

        $this->actingAs($superAdmin)->put('/system/settings', [
            'setup_section' => 'company-setup',
            'company_name' => 'Chahat Fiber ISP',
            'phone' => '01756272363',
        ])->assertRedirect(route('system.settings', ['tab' => 'company-setup']));
        $this->assertDatabaseHas('settings', ['key' => 'company_name', 'value' => 'Chahat Fiber ISP']);

        $this->actingAs($superAdmin)->put('/system/settings', [
            'setup_section' => 'payment-gateways',
            'gateways' => ['bkash' => ['enabled' => '1', 'mode' => 'live', 'merchant_number' => '01711112222']],
        ])->assertRedirect(route('system.settings', ['tab' => 'payment-gateways']));

        $this->actingAs($superAdmin)->put('/system/settings', [
            'setup_section' => 'email-setup',
            'mailer' => 'smtp',
            'host' => 'smtp.mailtrap.io',
            'port' => 587,
            'encryption' => 'tls',
            'from_address' => 'billing@chahat.isp',
        ])->assertRedirect(route('system.settings', ['tab' => 'email-setup']));

        $this->actingAs($superAdmin)->put('/system/settings', [
            'setup_section' => 'system-setup',
            'app_name' => 'Smart ISP Core',
            'timezone' => 'Asia/Dhaka',
            'currency_symbol' => '৳',
            'auto_invoice_day' => 1,
            'grace_days' => 5,
            'mikrotik_default_mode' => 'live',
            'portal_enabled' => '1',
        ])->assertRedirect(route('system.settings', ['tab' => 'system-setup']));
    }

    public function test_role_modules_matrix_write_vs_full_vs_read_and_dashboard_cards(): void
    {
        $superAdmin = $this->createStaffUser('super_admin', 'rm_admin');
        [, $client] = $this->createCustomerWithClient('rm_client', 'ISP-8899');
        $package = Package::firstOrFail();

        // 1. Roles & Role Modules tabs render exact columns and blank default checkboxes in modal
        $this->actingAs($superAdmin)->get('/system/app-users?tab=roles')
            ->assertOk()
            ->assertSee('RedirectURL')
            ->assertSee("Default(Can't Edit/Delete)", false);

        $permTabHtml = $this->actingAs($superAdmin)->get('/system/app-users?tab=permissions')
            ->assertOk()
            ->assertSee('Create New Role Module(Permission)')
            ->assertSee('DASHBOARD (EMPLOYEE)')
            ->assertSee('COMMON PERMISSIONS')
            ->getContent();

        $treePos = strpos($permTabHtml, 'id="rmTreeContainer"');
        $this->assertNotFalse($treePos);
        $treeSlice = substr($permTabHtml, $treePos, strpos($permTabHtml, 'id="rmSubInputsContainer"') - $treePos);
        $this->assertStringNotContainsString(' checked', $treeSlice);

        // 2. Create custom Role with RedirectURL
        $this->actingAs($superAdmin)->post('/system/roles', [
            'display_name' => 'Support Executive',
            'redirect_url' => '/clients',
            'status' => 'active',
        ])->assertRedirect(route('system.appUsers', ['tab' => 'roles']));

        $role = Role::where('display_name', 'Support Executive')->firstOrFail();
        $this->assertEquals('/clients', $role->redirect_url);

        // 3. Assign Dashboard cards (subset), Write on Clients, Read on Packages
        $this->actingAs($superAdmin)->post('/system/role-modules', [
            'role_id' => $role->id,
            'modules' => [
                'dashboard' => 'full',
                'client_edit' => 'write',
                'client_list' => 'read',
                'cfg_package' => 'read',
            ],
            'sub_permissions' => [
                'dashboard_cards' => ['TOTAL CLIENT', 'ONLINE CLIENTS'],
            ],
        ])->assertRedirect(route('system.appUsers', ['tab' => 'permissions']));

        $role->refresh();
        $this->assertEquals('active', $role->status);
        $this->assertEquals('write', $role->module_matrix['modules']['client_edit']);

        $staff = User::create([
            'role_id' => $role->id,
            'name' => 'RM Staff',
            'username' => 'rm_staff',
            'email' => 'rm_staff@smartisp.test',
            'phone' => '01700000099',
            'status' => 'active',
            'password' => Hash::make('Secret@123'),
        ]);

        // Dashboard only shows assigned cards
        $this->actingAs($staff)->get('/dashboard')
            ->assertOk()
            ->assertSee('Total Client')
            ->assertSee('Online Clients')
            ->assertDontSee('Monthly Bill');

        // Read on Packages allows GET, blocks POST
        $this->actingAs($staff)->get('/packages')->assertOk();
        $this->actingAs($staff)->post('/packages', ['name' => 'ShouldFail', 'price' => 500])->assertForbidden();

        // Write on Clients allows GET + edit + PUT, blocks DELETE (Full only)
        $this->actingAs($staff)->get('/clients')->assertOk();
        $this->actingAs($staff)->get("/clients/{$client->id}/edit")->assertOk();
        $this->actingAs($staff)->put("/clients/{$client->id}", [
            'name' => 'Updated By Write Role',
            'username' => $client->username,
            'phone' => $client->phone,
            'package_id' => $client->package_id,
            'monthly_fee' => $client->monthly_fee,
            'status' => $client->status,
            'connection_type' => $client->connection_type,
        ])->assertRedirect();
        $this->assertEquals('Updated By Write Role', $client->fresh()->name);

        // Delete action MUST be forbidden on Write permission
        $this->actingAs($staff)->delete("/clients/{$client->id}")->assertForbidden();

        // Upgrade client_edit to Full -> Delete MUST succeed
        $this->actingAs($superAdmin)->post('/system/role-modules', [
            'role_id' => $role->id,
            'modules' => [
                'client_edit' => 'full',
            ],
        ])->assertRedirect();

        $this->actingAs($staff->fresh())->delete("/clients/{$client->id}")->assertRedirect();
        $this->assertEquals('left', $client->fresh()->status);

        // Delete role modules clears matrix & sets status back to not_assigned
        $this->actingAs($superAdmin)->delete("/system/role-modules/{$role->id}")
            ->assertRedirect(route('system.appUsers', ['tab' => 'permissions']));
        $this->assertNull($role->fresh()->module_matrix);
        $this->assertEquals('not_assigned', $role->fresh()->status);
    }

    public function test_add_employee_standalone_and_assign_app_user_wizard_login(): void
    {
        $superAdmin = $this->createStaffUser('super_admin', 'emp_admin');

        // 1. Add New Employee page renders all 4 sections without username/password fields
        $this->actingAs($superAdmin)->get('/employees?tab=add')
            ->assertOk()
            ->assertSee('Basic Information')
            ->assertSee('Attendance Information')
            ->assertSee('Educational qualification')
            ->assertSee('Posting information')
            ->assertDontSee('Portal Password');

        // 2. Store Employee ONLY (no login account or role required)
        $this->actingAs($superAdmin)->post('/employees', [
            'name' => 'Rahim Technician',
            'phone' => '01755667788',
            'office_phone' => '01755667799',
            'gender' => 'Male',
            'marital_status' => 'Married',
            'district' => 'DHAKA',
            'upazila' => 'Mirpur',
            'in_time' => '09:00',
            'out_time' => '18:00',
            'joining_date' => '2026-12-01',
            'department' => 'Support',
            'designation' => 'Support Engineer',
        ])->assertRedirect(route('employees.index'));

        $employee = Employee::where('name', 'Rahim Technician')->firstOrFail();
        $this->assertNull($employee->user_id);

        // 3. Create Role & Role Module permissions for this employee's group
        $this->actingAs($superAdmin)->post('/system/roles', [
            'display_name' => 'Field Staff',
            'status' => 'active',
        ])->assertRedirect();
        $fieldRole = Role::where('display_name', 'Field Staff')->firstOrFail();

        $this->actingAs($superAdmin)->post('/system/role-modules', [
            'role_id' => $fieldRole->id,
            'modules' => [
                'dashboard' => 'read',
                'client_list' => 'read',
            ],
        ])->assertRedirect();

        // 4. App Users 3-step modal renders Employee dropdown + User Info step
        $this->actingAs($superAdmin)->get('/system/app-users?tab=users')
            ->assertOk()
            ->assertSee('Create New User')
            ->assertSee('Employee Assign')
            ->assertSee('Rahim Technician');

        // 5. Submit Create New User selecting that Employee + username + password + Role
        $this->actingAs($superAdmin)->post('/system/app-users', [
            'username' => 'rahim_app',
            'password' => 'Rahim@1234',
            'password_confirmation' => 'Rahim@1234',
            'status' => 'active',
            'employee_id' => $employee->id,
            'role_id' => $fieldRole->id,
        ])->assertRedirect(route('system.appUsers', ['tab' => 'users']));

        $employee->refresh();
        $this->assertNotNull($employee->user_id);
        $createdUser = User::where('username', 'rahim_app')->firstOrFail();
        $this->assertEquals('Rahim Technician', $createdUser->name);

        // 6. Log in using POST /login with the new username & password and verify permitted modules only
        auth()->logout();
        $this->post('/login', [
            'login' => 'rahim_app',
            'password' => 'Rahim@1234',
        ])->assertRedirect('/dashboard');

        $this->get('/clients')->assertOk();
        $this->get('/system/app-users')->assertForbidden();
        $this->get('/billing')->assertForbidden();

        // 7. User assigned POP Operator role in App Users (without a POP record) can log in without 403
        auth()->logout();
        $popRole = Role::where('name', 'pop_user')->firstOrFail();
        $this->actingAs($superAdmin)->post('/system/app-users', [
            'name' => 'MD Hanif',
            'username' => 'hanif_pop_op',
            'password' => 'Hanif@1234',
            'password_confirmation' => 'Hanif@1234',
            'status' => 'active',
            'role_id' => $popRole->id,
        ])->assertRedirect(route('system.appUsers', ['tab' => 'users']));

        auth()->logout();
        $this->post('/login', [
            'login' => 'hanif_pop_op',
            'password' => 'Hanif@1234',
        ])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertOk();

        // 8. User with role having Client List only (no Dashboard) lands cleanly on /clients after login (no 403!)
        auth()->logout();
        $clientOnlyRole = Role::create([
            'name' => 'client_viewer_only',
            'display_name' => 'Client Viewer Only',
            'status' => 'active',
        ]);
        $this->actingAs($superAdmin)->post('/system/role-modules', [
            'role_id' => $clientOnlyRole->id,
            'modules' => ['client_list' => 'read'],
        ])->assertRedirect();

        $this->actingAs($superAdmin)->post('/system/app-users', [
            'name' => 'Client Only User',
            'username' => 'client_only_u',
            'password' => 'Secret@1234',
            'password_confirmation' => 'Secret@1234',
            'status' => 'active',
            'role_id' => $clientOnlyRole->id,
        ])->assertRedirect();

        auth()->logout();
        $this->post('/login', [
            'login' => 'client_only_u',
            'password' => 'Secret@1234',
        ])->assertRedirect('/clients');
        $this->get('/clients')->assertOk();
    }

    public function test_navbar_quick_search_finds_users_and_links_to_full_profile(): void
    {
        $superAdmin = $this->createStaffUser('super_admin', 'qs_admin');
        [, $client] = $this->createCustomerWithClient('arko_pppoe', 'ISP-7744');
        $client->update([
            'name' => 'Arko Chowdhury',
            'pppoe_username' => 'ch0001_arko',
            'ip_address' => '10.60.1.99',
        ]);

        // Quick search endpoint matches case-insensitively by name, PPPoE, customer_id, IP, phone
        $res = $this->actingAs($superAdmin)->getJson('/clients/quick-search?q=arko')
            ->assertOk()
            ->assertJsonCount(1, 'results');

        $this->assertEquals('Arko Chowdhury', $res->json('results.0.name'));
        $this->assertEquals('ISP-7744', $res->json('results.0.customer_id'));
        $profileUrl = $res->json('results.0.url');
        $this->assertStringContainsString("/clients/{$client->id}", $profileUrl);

        // Clicking the user ID / result opens complete user profile information
        $this->actingAs($superAdmin)->get($profileUrl)
            ->assertOk()
            ->assertSee('Arko Chowdhury')
            ->assertSee('ISP-7744')
            ->assertSee('ch0001_arko')
            ->assertSee('10.60.1.99')
            ->assertSee('Billing History')
            ->assertSee('Payment History');

        // Normal client list search also matches by IP / PPPoE / name
        $this->actingAs($superAdmin)->get('/clients?search=10.60.1.99')
            ->assertOk()
            ->assertSee('Arko Chowdhury');
    }

    public function test_routeros_v7_rest_api_connection_and_sync_work_cleanly(): void
    {
        $admin = $this->createStaffUser('super_admin', 'ros7_admin');
        $server = Server::create([
            'name' => 'ROS7-REST-Router',
            'host' => '192.168.88.1',
            'api_port' => 443,
            'username_encrypted' => 'api_admin',
            'password_encrypted' => 'SecretPass7',
            'routeros_version' => 'Version 7.0+ (7.1 - Latest)',
            'timeout_seconds' => 10,
            'mode' => 'live',
            'is_enabled' => true,
            'connection_status' => 'disconnected',
        ]);

        \Illuminate\Support\Facades\Http::fake([
            'https://192.168.88.1/rest/system/resource' => \Illuminate\Support\Facades\Http::response([
                'version' => '7.16.1 (stable)',
                'board-name' => 'CCR2004-16G-2S+',
            ]),
            'https://192.168.88.1/rest/system/identity' => \Illuminate\Support\Facades\Http::response([
                'name' => 'Hanif-Core-v7',
            ]),
            'https://192.168.88.1/rest/ppp/profile' => \Illuminate\Support\Facades\Http::response([
                ['name' => '20M-Profile', 'rate-limit' => '20M/20M'],
            ]),
            'https://192.168.88.1/rest/ppp/secret' => \Illuminate\Support\Facades\Http::response([
                ['name' => 'v7_user1', 'password' => 'pass1', 'service' => 'pppoe', 'profile' => '20M-Profile', 'disabled' => 'false'],
            ]),
            'https://192.168.88.1/rest/ppp/active' => \Illuminate\Support\Facades\Http::response([
                ['name' => 'v7_user1', 'address' => '10.10.10.2', 'caller-id' => 'AA:BB:CC:DD:EE:77', 'uptime' => '2h10m'],
            ]),
        ]);

        $this->actingAs($admin)->post("/mikrotik/servers/{$server->id}/test")->assertSessionHas('success');
        $this->assertEquals('connected', $server->fresh()->connection_status);
        $this->assertEquals('7.16.1 (stable)', $server->fresh()->routeros_version);

        $this->actingAs($admin)->post("/mikrotik/servers/{$server->id}/sync")->assertSessionHas('success');
        $this->assertDatabaseHas('packages', ['mikrotik_profile' => '20M-Profile']);
    }

    public function test_client_list_filters_500_1000_mstatus_mac_bind_unbind_code_1_and_import_filtering(): void
    {
        $admin = $this->createStaffUser('super_admin', 'cl_admin');
        $server = Server::create([
            'name' => 'Demo-Server-CL',
            'host' => '10.10.1.1',
            'api_port' => 8728,
            'username_encrypted' => 'mkuser',
            'password_encrypted' => 'mkpass',
            'routeros_version' => 'Version 7.0+ (7.1 - Latest)',
            'timeout_seconds' => 5,
            'mode' => 'demo',
            'is_enabled' => true,
            'connection_status' => 'demo',
        ]);
        $pkg = Package::create([
            'code' => 'PKG-CL1',
            'name' => 'Home 20M',
            'download_speed_mbps' => 20,
            'upload_speed_mbps' => 20,
            'monthly_price' => 800,
            'validity_days' => 30,
            'mikrotik_profile' => '20M',
            'status' => 'active',
        ]);

        // 1. C.Code generates sequentially starting from 1 (NOT ISP-1001)
        $this->actingAs($admin)->post('/clients', [
            'name' => 'First Sequential Client',
            'phone' => '01711000001',
            'address' => 'Mirpur',
            'area' => 'Mirpur',
            'server_id' => $server->id,
            'package_id' => $pkg->id,
            'connection_type' => 'Optical Fiber',
            'protocol' => 'PPPoE',
            'status' => 'active',
            'pppoe_username' => 'seq_u1',
            'pppoe_password' => 'Pass123',
        ])->assertRedirect();

        $c1 = Client::where('pppoe_username', 'seq_u1')->firstOrFail();
        $this->assertEquals('1', $c1->customer_id);
        $c1->update(['mac_address' => 'AA:BB:CC:11:22:33', 'is_online' => true]);

        // 2. Client List shows 500, 1000, Apply Filter, interactive M.Status, Bind/Unbind MAC
        $this->actingAs($admin)->get('/clients?per_page=500&connection_type=Optical+Fiber&m_status=online')
            ->assertOk()
            ->assertSee('value="500"', false)
            ->assertSee('value="1000"', false)
            ->assertSee('Apply Filter')
            ->assertSee('mk-status-switch')
            ->assertSee('First Sequential Client');

        // 3. M.Status toggle switch disables then re-enables client cleanly
        $this->actingAs($admin)->postJson("/clients/{$c1->id}/toggle-mikrotik", ['enable' => false])
            ->assertOk()
            ->assertJson(['success' => true, 'enabled' => false]);
        $this->assertEquals('inactive', $c1->fresh()->status);
        $this->assertEquals('disabled', $c1->fresh()->mikrotik_status);

        $this->actingAs($admin)->postJson("/clients/{$c1->id}/toggle-mikrotik", ['enable' => true])
            ->assertOk()
            ->assertJson(['success' => true, 'enabled' => true]);
        $this->assertEquals('active', $c1->fresh()->status);

        // 4. Bind All & Unbind All PPPoE MAC Address work on backend
        $this->actingAs($admin)->post('/clients/bulk-action', [
            'action' => 'bind_mac',
            'client_ids' => [$c1->id],
        ])->assertSessionHas('success');

        $this->actingAs($admin)->post('/clients/bulk-action', [
            'action' => 'unbind_mac',
            'client_ids' => [$c1->id],
        ])->assertSessionHas('success');
        $this->assertNull($c1->fresh()->mac_address);

        // 5. MikroTik Import excludes already-imported users & keeps un-imported users; exported client gets C.Code = '2'
        $server->update(['mode' => 'live', 'api_port' => 443, 'timeout_seconds' => 2]);
        \Illuminate\Support\Facades\Http::fake([
            'https://10.10.1.1/rest/system/resource' => \Illuminate\Support\Facades\Http::response(['version' => '7.16 (stable)']),
            'https://10.10.1.1/rest/system/identity' => \Illuminate\Support\Facades\Http::response(['name' => 'Demo-Server-CL']),
            'https://10.10.1.1/rest/ppp/profile' => \Illuminate\Support\Facades\Http::response([['name' => '20M', 'rate-limit' => '20M/20M']]),
            'https://10.10.1.1/rest/ppp/secret' => \Illuminate\Support\Facades\Http::response([
                ['name' => 'seq_u1', 'password' => 'Pass123', 'profile' => '20M', 'service' => 'pppoe', 'disabled' => 'false'],
                ['name' => 'fresh_u2', 'password' => 'Pass222', 'profile' => '20M', 'service' => 'pppoe', 'disabled' => 'false'],
                ['name' => 'fresh_u3', 'password' => 'Pass333', 'profile' => '20M', 'service' => 'pppoe', 'disabled' => 'false'],
            ]),
            'https://10.10.1.1/rest/ppp/active' => \Illuminate\Support\Facades\Http::response([]),
        ]);
        $this->actingAs($admin)->get("/mikrotik/import?server_id={$server->id}")
            ->assertOk()
            ->assertDontSee('seq_u1')
            ->assertSee('fresh_u2')
            ->assertSee('fresh_u3');

        // Export ONLY fresh_u2 -> gets customer_id = '2', removed from import list, fresh_u3 remains!
        $this->actingAs($admin)->post('/mikrotik/import', [
            'server_id' => $server->id,
            'package_id' => $pkg->id,
            'selected' => ['fresh_u2'],
        ])->assertRedirect(route('clients.index'));

        $c2 = Client::where('pppoe_username', 'fresh_u2')->firstOrFail();
        $this->assertEquals('2', $c2->customer_id);

        $this->actingAs($admin)->get("/mikrotik/import?server_id={$server->id}")
            ->assertOk()
            ->assertDontSee('fresh_u2')
            ->assertSee('fresh_u3');
    }

    public function test_billing_list_500_1000_apply_filter_search_and_numbers_only_pagination(): void
    {
        $admin = $this->createStaffUser('super_admin', 'bl_admin');
        $pkg = Package::create([
            'code' => 'PKG-BL1',
            'name' => 'Gold 15M',
            'download_speed_mbps' => 15,
            'upload_speed_mbps' => 15,
            'monthly_price' => 600,
            'validity_days' => 30,
            'mikrotik_profile' => '15M',
            'status' => 'active',
        ]);

        $clientService = app(\App\Services\ClientService::class);
        for ($i = 1; $i <= 16; $i++) {
            $clientService->createClient([
                'customer_id' => (string) (50 + $i),
                'name' => $i === 2 ? 'Special Billing Client' : "Regular Client {$i}",
                'phone' => $i === 2 ? '01899887766' : '0170000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'address' => 'Mirpur',
                'area' => 'Mirpur',
                'package_id' => $pkg->id,
                'connection_type' => 'Optical Fiber',
                'protocol' => 'PPPoE',
                'pppoe_username' => $i === 2 ? 'bl_special_user' : "bl_reg_{$i}",
                'monthly_fee' => 600,
                'status' => 'active',
            ], $admin);
        }
        app(\App\Services\BillingService::class)->generateMonthlyInvoices(now()->format('Y-m'), null, $admin);

        // 1. Billing List renders 500, 1000, Apply Filter, and numbers-only pagination (no giant < > SVG arrows!)
        $html = $this->actingAs($admin)->get('/billing?per_page=15')
            ->assertOk()
            ->assertSee('value="500"', false)
            ->assertSee('value="1000"', false)
            ->assertSee('Apply Filter')
            ->assertSee('Pagination Navigation')
            ->getContent();

        $navPos = strpos($html, 'aria-label="Pagination Navigation"');
        $this->assertNotFalse($navPos);
        $navSlice = substr($html, $navPos, strpos($html, '</nav>', $navPos) - $navPos);
        $this->assertStringNotContainsString('<svg', $navSlice);
        $this->assertStringContainsString('>1<', $navSlice);
        $this->assertStringContainsString('>2<', $navSlice);

        // Default per_page on both Client List and Billing List is 100; selecting another size reloads with that exact count
        $this->actingAs($admin)->get('/clients')
            ->assertOk()
            ->assertSee('<option value="100" selected>100</option>', false);
        $this->actingAs($admin)->get('/billing')
            ->assertOk()
            ->assertSee('<option value="100" selected>100</option>', false);
        $this->actingAs($admin)->get('/clients?per_page=15')
            ->assertOk()
            ->assertSee('<option value="15" selected>15</option>', false);

        // 2. Search matches by C.Code, PPPoE Username, or Phone
        $this->actingAs($admin)->get('/billing?search=52')->assertOk()->assertSee('Special Billing Client');
        $this->actingAs($admin)->get('/billing?search=BL_SPECIAL_USER')->assertOk()->assertSee('Special Billing Client');
        $this->actingAs($admin)->get('/billing?search=01899887766')->assertOk()->assertSee('Special Billing Client');

        // 3. Billing List removes green ® from C.Code and supports sorting by ID/IP, Zone, Ex.Date
        $this->actingAs($admin)->get('/billing?sort=pppoe_username&dir=asc')
            ->assertOk()
            ->assertDontSee('&reg;', false);
        $this->actingAs($admin)->get('/billing?sort=zone&dir=desc')->assertOk();
        $this->actingAs($admin)->get('/billing?sort=due_date&dir=asc')->assertOk();

        // 4. Client List supports sorting by C.Code, ID/IP, Zone, plus PPPoE Sync, MAC Refresh, and Lock/Unlock toggle
        $this->actingAs($admin)->get('/clients?sort=customer_id&dir=asc')->assertOk();
        $this->actingAs($admin)->get('/clients?sort=pppoe_username&dir=desc')->assertOk();
        $this->actingAs($admin)->get('/clients?sort=zone&dir=asc')->assertOk();

        $srv = Server::create([
            'name' => 'Demo-Lock-Srv',
            'host' => '10.9.9.1',
            'api_port' => 8728,
            'username_encrypted' => 'u',
            'password_encrypted' => 'p',
            'routeros_version' => 'Version 7.0+ (7.1 - Latest)',
            'timeout_seconds' => 5,
            'mode' => 'demo',
            'is_enabled' => true,
            'connection_status' => 'demo',
        ]);
        $lockClient = Client::where('pppoe_username', 'bl_special_user')->firstOrFail();
        $lockClient->update([
            'server_id' => $srv->id,
            'mac_address' => 'F0:B4:D2:0E:D0:FB',
            'is_online' => false,
            'mac_locked' => false,
        ]);

        // PPPoE sync & MAC refresh succeed cleanly even when client is offline (shows white dot)
        $this->actingAs($admin)->post("/clients/{$lockClient->id}/sync-mikrotik")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->actingAs($admin)->post("/clients/{$lockClient->id}/sync-mikrotik", ['context' => 'mac'])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Click Lock -> binds MAC as caller-id (mac_locked = true), click again -> Unlocks (mac_locked = false)
        $this->actingAs($admin)->post("/clients/{$lockClient->id}/toggle-mac-lock")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue((bool) $lockClient->fresh()->mac_locked);

        $this->actingAs($admin)->post("/clients/{$lockClient->id}/toggle-mac-lock")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertFalse((bool) $lockClient->fresh()->mac_locked);
    }

    public function test_assign_to_employee_transfers_clients_visible_in_assigned_users_dashboard_lists_and_monitoring(): void
    {
        $admin = $this->createStaffUser('super_admin', 'admin_assign_owner');

        $hanifUser = $this->createStaffUser('pop_user', 'hanif');
        $hanifUser->update([
            'custom_modules' => ['dashboard.view', 'clients.view', 'clients.manage', 'invoices.view', 'invoices.manage', 'payments.record', 'mikrotik.view', 'support.view'],
        ]);
        $hanifEmployee = Employee::create([
            'user_id' => $hanifUser->id,
            'employee_code' => 'EMP-9001',
            'name' => 'MD: Hanif',
            'phone' => '01711009900',
            'designation' => 'POP Operator',
            'department' => 'Operations',
            'joining_date' => now()->toDateString(),
            'salary' => 15000,
            'status' => 'active',
        ]);

        $srv = Server::create([
            'name' => 'MG-Assign-Srv',
            'host' => '10.10.20.1',
            'api_port' => 8728,
            'username_encrypted' => 'u',
            'password_encrypted' => 'p',
            'routeros_version' => 'Version 7.0+ (7.1 - Latest)',
            'timeout_seconds' => 5,
            'mode' => 'demo',
            'is_enabled' => true,
            'connection_status' => 'demo',
        ]);
        $pkg = Package::create([
            'code' => 'PACK-500-ASSIGN',
            'name' => 'Pack-500TK',
            'download_speed_mbps' => 10,
            'upload_speed_mbps' => 10,
            'monthly_price' => 500,
            'status' => 'active',
        ]);

        $makeClient = function (string $code, string $name, string $pppoe, bool $online) use ($pkg, $srv) {
            $u = $this->createStaffUser('customer', $pppoe);
            $c = Client::create([
                'user_id' => $u->id,
                'package_id' => $pkg->id,
                'server_id' => $srv->id,
                'customer_id' => $code,
                'name' => $name,
                'phone' => '0170000'.str_pad($code, 4, '0', STR_PAD_LEFT),
                'address' => 'Dhaka',
                'area' => 'Dhaka',
                'zone' => 'DHAKA',
                'pppoe_username' => $pppoe,
                'ip_address' => '10.60.1.'.((int) $code - 290),
                'connection_type' => 'Optical Fiber',
                'monthly_fee' => 500,
                'status' => 'active',
                'mikrotik_status' => 'active',
                'is_online' => $online,
                'joining_date' => now()->toDateString(),
            ]);
            $inv = Invoice::create([
                'invoice_number' => 'INV-ASSIGN-'.$code,
                'client_id' => $c->id,
                'billing_month' => now()->format('Y-m'),
                'billing_period_start' => now()->startOfMonth()->toDateString(),
                'billing_period_end' => now()->endOfMonth()->toDateString(),
                'invoice_date' => now()->toDateString(),
                'due_date' => now()->addDays(10)->toDateString(),
                'subtotal' => 500,
                'total_amount' => 500,
                'paid_amount' => 0,
                'due_amount' => 500,
                'status' => 'unpaid',
                'generated_by' => 1,
            ]);

            return [$c, $inv];
        };

        [$c1, $inv1] = $makeClient('301', 'Assigned Client One', 'assigned_u1', true);
        [$c2, $inv2] = $makeClient('302', 'Assigned Client Two', 'assigned_u2', false);
        [$c3, $inv3] = $makeClient('303', 'Other Unassigned Client', 'other_u3', true);

        // Assign c1 via Client List bulk action and c2 via Billing List bulk action
        $this->actingAs($admin)->post('/clients/bulk-action', [
            'action' => 'assign_employee',
            'employee_id' => $hanifEmployee->id,
            'client_ids' => [$c1->id],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($admin)->post('/billing/bulk-action', [
            'action' => 'assign_employee',
            'employee_id' => $hanifEmployee->id,
            'invoice_ids' => [$inv2->id],
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertEquals($hanifEmployee->id, $c1->fresh()->assigned_technician_id);
        $this->assertEquals($hanifEmployee->id, $c2->fresh()->assigned_technician_id);
        $this->assertNull($c3->fresh()->assigned_technician_id);

        // Dashboard reflects transferred clients + online count + navbar monitoring badge
        $dashResp = $this->actingAs($hanifUser)->get('/dashboard')->assertOk();
        $stats = $dashResp->viewData('stats');
        $this->assertSame(2, $stats['total_clients']);
        $this->assertSame(2, $stats['running_clients']);
        $this->assertSame(1, $stats['online_clients']);
        $dashResp->assertSee('Online Client Monitoring', false);

        // Client List & Billing List show transferred clients only (never unassigned c3)
        $this->actingAs($hanifUser)->get('/clients')
            ->assertOk()
            ->assertSee('Assigned Client One')
            ->assertSee('Assigned Client Two')
            ->assertDontSee('Other Unassigned Client');

        $this->actingAs($hanifUser)->get('/billing')
            ->assertOk()
            ->assertSee('Assigned Client One')
            ->assertSee('Assigned Client Two')
            ->assertDontSee('Other Unassigned Client');

        // Direct client profile & controls allowed for assigned clients, forbidden for unassigned
        $this->actingAs($hanifUser)->get("/clients/{$c1->id}")->assertOk()->assertSee('Assigned Client One');
        $this->actingAs($hanifUser)->get("/clients/{$c3->id}")->assertForbidden();

        // Online Client Monitoring shows online assigned client on shared server
        $this->actingAs($hanifUser)->get('/mikrotik/connections')
            ->assertOk()
            ->assertSee('Assigned Client One')
            ->assertDontSee('Other Unassigned Client');
    }
}
