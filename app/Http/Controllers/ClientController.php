<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Server;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BillingService;
use App\Services\MikroTikService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class ClientController extends Controller
{
    public function __construct(
        protected BillingService $billingService,
        protected MikroTikService $mikroTikService
    ) {}

    protected function getEmployeeOptions()
    {
        $employees = Employee::where('status', 'active')->orderBy('name')->get();

        if ($employees->isEmpty()) {
            $employees = Employee::orderBy('name')->get();
        }

        if ($employees->isEmpty()) {
            $employees = User::whereHas('role', fn ($q) => $q->where('name', '!=', 'customer'))
                ->orderBy('name')
                ->get()
                ->map(function ($u) {
                    $emp = new Employee();
                    $emp->id = $u->id;
                    $emp->name = $u->name;
                    $emp->designation = 'Staff';

                    return $emp;
                });
        }

        return $employees;
    }

    protected function getZoneOptions(): array
    {
        $popNames = Pop::orderBy('name')->pluck('name')->filter()->all();
        $clientZones = Client::whereNotNull('zone')->where('zone', '!=', '')->distinct()->pluck('zone')->all();

        return array_values(array_unique(array_merge($popNames, $clientZones)));
    }

    public function create(Request $request): View
    {
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $mikrotikProfiles = Package::whereNotNull('mikrotik_profile')
            ->where('mikrotik_profile', '!=', '')
            ->distinct()
            ->pluck('mikrotik_profile')
            ->values()
            ->all();

        $prefill = [
            'request_id' => $request->get('request_id'),
            'name' => $request->get('name'),
            'phone' => $request->get('phone'),
            'email' => $request->get('email'),
            'address' => $request->get('address'),
            'zone' => $request->get('zone'),
            'package_id' => $request->get('package_id'),
        ];

        return view('clients.create', compact(
            'packages',
            'pops',
            'zones',
            'servers',
            'employees',
            'mikrotikProfiles',
            'prefill'
        ));
    }

    public function edit(Client $client): View
    {
        $client->load(['user', 'package', 'pop', 'server']);
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = Pop::orderBy('name')->get();
        $zones = $this->getZoneOptions();
        $servers = Server::orderBy('name')->get();
        $employees = $this->getEmployeeOptions();
        $mikrotikProfiles = Package::whereNotNull('mikrotik_profile')
            ->where('mikrotik_profile', '!=', '')
            ->distinct()
            ->pluck('mikrotik_profile')
            ->values()
            ->all();

        return view('clients.edit', compact(
            'client',
            'packages',
            'pops',
            'zones',
            'servers',
            'employees',
            'mikrotikProfiles'
        ));
    }
