<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\CustomerRequestController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\MikroTikController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PopController;
use App\Http\Controllers\Portal\CustomerPortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\SystemController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/profile', [AuthController::class, 'profile'])->name('profile.edit');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifications', [SystemController::class, 'notifications'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [SystemController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [SystemController::class, 'markAllNotificationsRead'])->name('notifications.readAll');

    Route::middleware('staff')->group(function () {
        Route::post('/pops/leave-impersonation', [PopController::class, 'leaveImpersonation'])->name('pops.leaveImpersonation');

        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:dashboard.view')
            ->name('dashboard');

        Route::prefix('requests')->name('requests.')->middleware('permission:requests.manage')->group(function () {
            Route::get('/', [CustomerRequestController::class, 'index'])->name('index');
            Route::get('/create', [CustomerRequestController::class, 'create'])->name('create');
            Route::post('/', [CustomerRequestController::class, 'store'])->name('store');
            Route::post('/{customerRequest}/approve', [CustomerRequestController::class, 'approve'])->name('approve');
            Route::post('/{customerRequest}/reject', [CustomerRequestController::class, 'reject'])->name('reject');
        });

        Route::prefix('clients')->name('clients.')->group(function () {
            Route::get('/', [ClientController::class, 'index'])->middleware('permission:clients.view')->name('index');
            Route::get('/left', [ClientController::class, 'leftClients'])->middleware('permission:clients.view')->name('left');
            Route::get('/quick-search', [ClientController::class, 'quickSearch'])->middleware('permission:clients.view')->name('quickSearch');
            Route::post('/bulk-action', [ClientController::class, 'bulkAction'])->middleware('permission:clients.manage')->name('bulkAction');
            Route::get('/create', [ClientController::class, 'create'])->middleware('permission:clients.manage')->name('create');
            Route::post('/', [ClientController::class, 'store'])->middleware('permission:clients.manage')->name('store');
            Route::get('/servers/{server}/profiles', [ClientController::class, 'serverProfiles'])->middleware('permission:clients.view')->name('serverProfiles');
            Route::post('/{client}/sync-mikrotik', [ClientController::class, 'syncMikrotikState'])->middleware('permission:clients.manage')->name('syncMikrotik');
            Route::post('/{client}/toggle-mac-lock', [ClientController::class, 'toggleMacLock'])->middleware('permission:clients.manage')->name('toggleMacLock');
            Route::post('/{client}/toggle-mikrotik', [ClientController::class, 'toggleMikrotikStatus'])->middleware('permission:clients.manage')->name('toggleMikrotik');
            Route::get('/{client}', [ClientController::class, 'show'])->middleware('permission:clients.view')->name('show');
            Route::get('/{client}/edit', [ClientController::class, 'edit'])->middleware('permission:clients.manage')->name('edit');
            Route::put('/{client}', [ClientController::class, 'update'])->middleware('permission:clients.manage')->name('update');
            Route::delete('/{client}', [ClientController::class, 'destroy'])->middleware('permission:clients.manage')->name('destroy');
        });

        Route::prefix('packages')->name('packages.')->group(function () {
            Route::get('/', [PackageController::class, 'index'])->middleware('permission:packages.view')->name('index');
            Route::put('/{package}/selling-rate', [PackageController::class, 'updateSellingRate'])->middleware('permission:packages.view')->name('sellingRate');
            Route::get('/create', [PackageController::class, 'create'])->middleware('permission:packages.manage')->name('create');
            Route::post('/', [PackageController::class, 'store'])->middleware('permission:packages.manage')->name('store');
            Route::get('/{package}/edit', [PackageController::class, 'edit'])->middleware('permission:packages.manage')->name('edit');
            Route::put('/{package}', [PackageController::class, 'update'])->middleware('permission:packages.manage')->name('update');
            Route::delete('/{package}', [PackageController::class, 'destroy'])->middleware('permission:packages.manage')->name('destroy');
        });

        Route::prefix('subscriptions')->name('subscriptions.')->middleware('permission:subscriptions.manage')->group(function () {
            Route::get('/', [SubscriptionController::class, 'index'])->name('index');
            Route::get('/create', [SubscriptionController::class, 'create'])->name('create');
            Route::post('/', [SubscriptionController::class, 'store'])->name('store');
            Route::post('/{subscription}/renew', [SubscriptionController::class, 'renew'])->name('renew');
            Route::post('/{subscription}/cancel', [SubscriptionController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('billing')->name('billing.')->group(function () {
            Route::get('/', [BillingController::class, 'index'])->middleware('permission:invoices.view')->name('index');
            Route::post('/generate-monthly', [BillingController::class, 'generateMonthly'])->middleware('permission:invoices.manage')->name('generateMonthly');
            Route::post('/invoices', [BillingController::class, 'store'])->middleware('permission:invoices.manage')->name('store');
            Route::get('/invoices/{invoice}', [BillingController::class, 'show'])->middleware('permission:invoices.view')->name('show');
            Route::get('/invoices/{invoice}/print', [BillingController::class, 'print'])->middleware('permission:invoices.view')->name('print');
            Route::get('/invoices/{invoice}/pdf', [BillingController::class, 'downloadPdf'])->middleware('permission:invoices.view')->name('pdf');
            Route::post('/invoices/{invoice}/void', [BillingController::class, 'void'])->middleware('permission:invoices.manage')->name('void');
            Route::post('/invoices/{invoice}/extend-date', [BillingController::class, 'extendDueDate'])->middleware('permission:invoices.manage')->name('extendDate');
            Route::post('/clients/{client}/toggle-mikrotik', [BillingController::class, 'toggleMikrotikStatus'])->middleware('permission:invoices.manage')->name('toggleMikrotik');
            Route::post('/bulk-action', [BillingController::class, 'bulkAction'])->middleware('permission:invoices.manage')->name('bulkAction');

            Route::get('/payments', [BillingController::class, 'payments'])->middleware('permission:invoices.view')->name('payments');
            Route::post('/payments', [BillingController::class, 'storePayment'])->middleware('permission:payments.record')->name('payments.store');
            Route::post('/payments/bulk-action', [BillingController::class, 'bulkPaymentAction'])->middleware('permission:payments.record')->name('payments.bulkAction');
            Route::get('/payments/{payment}/receipt', [BillingController::class, 'receipt'])->middleware('permission:invoices.view')->name('receipt');
        });

        Route::prefix('mikrotik')->name('mikrotik.')->group(function () {
            Route::get('/', [MikroTikController::class, 'index'])->middleware('permission:mikrotik.view')->name('index');
            Route::get('/servers', fn () => redirect()->route('mikrotik.index'))->middleware('permission:mikrotik.view');
            Route::post('/servers', [MikroTikController::class, 'store'])->middleware('permission:mikrotik.manage')->name('store');
            Route::get('/servers/{server}/edit', [MikroTikController::class, 'edit'])->middleware('permission:mikrotik.manage')->name('edit');
            Route::put('/servers/{server}', [MikroTikController::class, 'update'])->middleware('permission:mikrotik.manage')->name('update');
            Route::delete('/servers/{server}', [MikroTikController::class, 'destroy'])->middleware('permission:mikrotik.manage')->name('destroy');
            Route::post('/servers/{server}/toggle', [MikroTikController::class, 'toggle'])->middleware('permission:mikrotik.manage')->name('toggle');
            Route::post('/servers/{server}/test', [MikroTikController::class, 'testConnection'])->middleware('permission:mikrotik.manage')->name('test');
            Route::post('/servers/{server}/sync', [MikroTikController::class, 'sync'])->middleware('permission:mikrotik.manage')->name('sync');

            Route::get('/connections', [MikroTikController::class, 'activeConnections'])->middleware('permission:mikrotik.view')->name('connections');
            Route::post('/sync-all', [MikroTikController::class, 'syncAllMonitoring'])->middleware('permission:mikrotik.view')->name('syncAll');
            Route::get('/backups', [MikroTikController::class, 'backups'])->middleware('permission:mikrotik.manage')->name('backups');
            Route::post('/servers/{server}/backup', [MikroTikController::class, 'createBackup'])->middleware('permission:mikrotik.manage')->name('backup.create');
            Route::get('/import', [MikroTikController::class, 'importForm'])->middleware('permission:mikrotik.manage,clients.manage')->name('import');
            Route::post('/import', [MikroTikController::class, 'executeImport'])->middleware('permission:mikrotik.manage,clients.manage')->name('import.execute');
            Route::get('/bulk-import', [MikroTikController::class, 'bulkImportForm'])->middleware('permission:mikrotik.manage,clients.manage')->name('bulkImport');
            Route::post('/bulk-import', [MikroTikController::class, 'executeBulkImport'])->middleware('permission:mikrotik.manage,clients.manage')->name('bulkImport.execute');
            Route::get('/logs', [MikroTikController::class, 'logs'])->middleware('permission:mikrotik.view')->name('logs');
        });

        Route::prefix('support')->name('support.')->group(function () {
            Route::get('/categories', [SupportTicketController::class, 'categories'])->middleware('permission:tickets.manage')->name('categories');
            Route::post('/categories', [SupportTicketController::class, 'storeCategory'])->middleware('permission:tickets.manage')->name('categories.store');
            Route::post('/categories/{category}/toggle', [SupportTicketController::class, 'toggleCategory'])->middleware('permission:tickets.manage')->name('categories.toggle');

            Route::get('/', [SupportTicketController::class, 'index'])->middleware('permission:tickets.view')->name('index');
            Route::get('/history', [SupportTicketController::class, 'history'])->middleware('permission:tickets.view')->name('history');
            Route::post('/', [SupportTicketController::class, 'store'])->middleware('permission:tickets.manage')->name('store');
            Route::get('/{ticket}', [SupportTicketController::class, 'show'])->middleware('permission:tickets.view')->name('show');
            Route::post('/{ticket}/reply', [SupportTicketController::class, 'reply'])->middleware('permission:tickets.manage')->name('reply');
            Route::post('/{ticket}/status', [SupportTicketController::class, 'updateStatus'])->middleware('permission:tickets.manage')->name('status');
        });

        Route::prefix('employees')->name('employees.')->group(function () {
            Route::middleware('permission:employees.manage')->group(function () {
                Route::get('/', [EmployeeController::class, 'index'])->name('index');
                Route::post('/', [EmployeeController::class, 'store'])->name('store');
                Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])->name('edit');
                Route::put('/{employee}', [EmployeeController::class, 'update'])->name('update');

                Route::get('/leaves', [EmployeeController::class, 'leaves'])->name('leaves');
                Route::post('/leaves', [EmployeeController::class, 'storeLeave'])->name('leaves.store');
                Route::post('/leaves/{leave}/status', [EmployeeController::class, 'updateLeaveStatus'])->name('leaves.status');

                Route::post('/tasks', [EmployeeController::class, 'storeTask'])->name('tasks.store');
            });

            Route::get('/tasks', [EmployeeController::class, 'tasks'])
                ->middleware('permission:employees.manage,tasks.view')
                ->name('tasks');
            Route::post('/tasks/{task}/status', [EmployeeController::class, 'updateTaskStatus'])
                ->middleware('permission:employees.manage,tasks.view')
                ->name('tasks.status');
        });

        Route::prefix('pops')->name('pops.')->middleware('permission:pops.manage')->group(function () {
            Route::get('/', [PopController::class, 'index'])->name('index');
            Route::post('/', [PopController::class, 'store'])->name('store');
            Route::put('/{pop}', [PopController::class, 'update'])->name('update');
            Route::delete('/{pop}', [PopController::class, 'destroy'])->name('destroy');
            Route::post('/{pop}/login-as', [PopController::class, 'loginAs'])->name('loginAs');
            Route::post('/{pop}/toggle-flag', [PopController::class, 'toggleFlag'])->name('toggleFlag');
            Route::get('/network-diagram', [PopController::class, 'networkDiagram'])->name('diagram');
        });

        Route::prefix('reports')->name('reports.')->middleware('permission:reports.view')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/export-due-invoices', [ReportController::class, 'exportDueInvoices'])->name('exportDue');
        });

        Route::prefix('system')->name('system.')->group(function () {
            Route::middleware('permission:roles.manage')->group(function () {
                Route::get('/app-users', [SystemController::class, 'appUsers'])->name('appUsers');
                Route::post('/app-users', [SystemController::class, 'storeAppUser'])->name('appUsers.store');
                Route::put('/app-users/{user}', [SystemController::class, 'updateAppUser'])->name('appUsers.update');
                Route::post('/app-users/{user}/toggle', [SystemController::class, 'toggleAppUserStatus'])->name('appUsers.toggle');
                Route::delete('/app-users/{user}', [SystemController::class, 'destroyAppUser'])->name('appUsers.destroy');

                Route::get('/roles', [SystemController::class, 'roles'])->name('roles');
                Route::post('/roles', [SystemController::class, 'storeRole'])->name('roles.store');
                Route::put('/roles/{role}', [SystemController::class, 'updateRole'])->name('roles.update');
                Route::delete('/roles/{role}', [SystemController::class, 'destroyRole'])->name('roles.destroy');
                Route::put('/roles/{role}/permissions', [SystemController::class, 'updateRolePermissions'])->name('roles.permissions');
                Route::post('/role-modules', [SystemController::class, 'storeRoleModules'])->name('roleModules.store');
                Route::delete('/role-modules/{role}', [SystemController::class, 'destroyRoleModules'])->name('roleModules.destroy');

                Route::put('/portal-menus', [SystemController::class, 'updatePortalMenus'])->name('portalMenus.update');
            });
            Route::get('/logs', [SystemController::class, 'activityLogs'])->middleware('permission:logs.view')->name('logs');
            Route::get('/settings', [SystemController::class, 'settings'])->middleware('permission:settings.manage')->name('settings');
            Route::put('/settings', [SystemController::class, 'updateSettings'])->middleware('permission:settings.manage')->name('settings.update');
        });
    });

    Route::prefix('portal')->name('portal.')->middleware('customer')->group(function () {
        Route::get('/', [CustomerPortalController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [CustomerPortalController::class, 'profile'])->name('profile');
        Route::get('/package', [CustomerPortalController::class, 'package'])->name('package');
        Route::get('/invoices', [CustomerPortalController::class, 'invoices'])->name('invoices');
        Route::get('/invoices/{invoice}', [CustomerPortalController::class, 'showInvoice'])->name('invoices.show');
        Route::get('/invoices/{invoice}/pdf', [CustomerPortalController::class, 'downloadInvoicePdf'])->name('invoices.pdf');
        Route::get('/payments', [CustomerPortalController::class, 'payments'])->name('payments');
        Route::get('/payments/{payment}/receipt', [CustomerPortalController::class, 'receipt'])->name('payments.receipt');
        Route::get('/tickets', [CustomerPortalController::class, 'tickets'])->name('tickets');
        Route::post('/tickets', [CustomerPortalController::class, 'storeTicket'])->name('tickets.store');
        Route::get('/tickets/{ticket}', [CustomerPortalController::class, 'showTicket'])->name('tickets.show');
        Route::post('/tickets/{ticket}/reply', [CustomerPortalController::class, 'replyTicket'])->name('tickets.reply');
        Route::put('/password', [CustomerPortalController::class, 'updatePassword'])->name('password.update');
    });
});
