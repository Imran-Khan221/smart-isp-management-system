<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Server;
use App\Models\Setting;
use App\Services\ActivityLogger;
use App\Services\ClientService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    public function __construct(protected ClientService $clientService) {}

    public function index(Request $request): View|StreamedResponse
    {
        $query = Client::with(['package', 'pop', 'server', 'user', 'assignedTechnician']);

        if ($search = $request->string('search')->trim()->toString()) {$query->where(function ($q) use ($search) {
                $q->where('customer_id', 'like', "\%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('pppoe_username', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%")
                    ->orWhere('zone', 'like', "%{$search}%");
            });
        }

        if ($status =$request->string('status')->toString()) {
            if ($status === 'waiver') {$query->where('is_waiver', true);
            } else {
                $query->where('status',$status);
            }
        }
        if ($packageId =$request->integer('package_id')) {
            $query->where('package_id',$packageId);
        }
        if ($popId =$request->integer('pop_id')) {
            $query->where('pop_id',$popId);
        }
        if ($serverId =$request->integer('server_id')) {
            $query->where('server_id',$serverId);
        }

        if ($request->get('export') === 'excel') {$rows = (clone $query)->latest()->get();$filename = 'client-list-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {$handle = fopen('php://output', 'w');
                fputcsv($handle, ['C.Code', 'ID/IP', 'Cus. Name', 'Mobile', 'Zone', 'Conn. Type', 'Cus. Type', 'Package/Speed', 'M.Bill', 'Server', 'B.Status', 'M.Status']);
                foreach ($rows as$c) {
                    $bStatus =$c->is_waiver ? 'Free' : ($c->status === 'left' ? 'Left' : ucfirst($c->status));
                    fputcsv($handle, [
                        $c->customer_id,$c->pppoe_username ?: $c->customer_id,$c->name,
                        $c->phone,$c->pop?->name ?? $c->zone ?? $c->area,
                        $c->connection_type,$c->is_waiver ? 'VIP/Free' : 'Home',
                        $c->package ? ($c->package->name.' ('.number_format($c->package->monthly_price, 0).')') : 'None',
                        $c->monthly_fee,$c->server?->name ?? 'Main',
                        $bStatus,
                        ucfirst($c->status),
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $sort =$request->string('sort', 'latest')->toString();
        match ($sort) {
            'name_asc' => $query->orderBy('name'),
            'id_asc' => $query->orderBy('customer_id'),
            'fee_desc' => $query->orderByDesc('monthly_fee'),
            default => $query->latest(),
        };

        $perPage = in_array((int) $request->get('per_page'), [15, 25, 50, 100]) ? (int)$request->get('per_page') : 100;
        $clients = $query->paginate($perPage)->withQueryString();

        $stats = [
            'running_clients' => Client::where('status', '!=', 'left')->count(),
            'new_clients' => Client::whereMonth('created_at', now()->month)->whereYear('created_at', now()->year)->count(),
            'renewed_clients' => Client::where('status', 'active')->whereMonth('updated_at', now()->month)->count(),
            'waiver_clients' => Client::where('is_waiver', true)->orWhere('monthly_fee', '<=', 0)->count(),
        ];

        $packages = Package::orderBy('monthly_price')->get();$pops = Pop::orderBy('name')->get();
        $servers = Server::orderBy('name')->get();$employees = Employee::where('status', 'active')->orderBy('name')->get();

        return view('clients.index', compact('clients', 'stats', 'packages', 'pops', 'servers', 'employees'));
    }

    public function leftClients(Request $request): View
    {
        $query = Client::with(['package', 'pop'])->where('status', 'left');
        if ($search = $request->string('search')->trim()->toString()) {$query->where(function ($q) use ($search) {
                $q->where('customer_id', 'like', "\%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $clients =$query->latest('left_at')->paginate(15)->withQueryString();

        return view('clients.left', compact('clients'));
    }

    public function create(): View
    {
        $nextCustomerId =$this->clientService->generateCustomerId();
        $packages = Package::where('status', 'active')->orderBy('monthly_price')->get();$pops = Pop::orderBy('name')->get();
        $servers = Server::where('is_enabled', true)->orderBy('name')->get();$technicians = Employee::where('status', 'active')->orderBy('name')->get();

        // Load configured Districts & Upazilas from Configuration
        $districtSetting = Setting::where('key', 'config_list_district')->first();$districts = $districtSetting &&$districtSetting->value
            ? (json_decode($districtSetting->value, true) ?: [])
            : [
                ['name' => 'DHAKA', 'code' => 'DHK', 'status' => 'Active'],
                ['name' => 'GAZIPUR', 'code' => 'GZP', 'status' => 'Active'],
                ['name' => 'NARAYANGANJ', 'code' => 'NRG', 'status' => 'Active'],
            ];

        $upazilaSetting = Setting::where('key', 'config_list_upazila')->first();$upazilas = $upazilaSetting &&$upazilaSetting->value
            ? (json_decode($upazilaSetting->value, true) ?: [])
            : [
                ['name' => 'Mirpur', 'code' => 'DHAKA', 'status' => 'Active'],
                ['name' => 'Uttara', 'code' => 'DHAKA', 'status' => 'Active'],
                ['name' => 'Dhanmondi', 'code' => 'DHAKA', 'status' => 'Active'],
                ['name' => 'Savar', 'code' => 'DHAKA', 'status' => 'Active'],
            ];

        return view('clients.create', compact('nextCustomerId', 'packages', 'pops', 'servers', 'technicians', 'districts', 'upazilas'));
    }

    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client =$this->clientService->createClient($request->validated(),$request->user());

        return redirect()->route('clients.index')
            ->with('success', "Client {$client->customer_id} ({$client->name}) created successfully.");
    }

    public function show(Client $client): View
    {
        $client->load([
            'user',
            'pop',
            'package',
            'server',
            'assignedTechnician',
            'subscriptions.package',
            'invoices.items',
            'payments.invoice',
            'tickets.category',
        ]);

        return view('clients.show', compact('client'));
    }

    public function edit(Client $client): View
    {
        $packages = Package::orderBy('monthly_price')->get();$pops = Pop::orderBy('name')->get();
        $servers = Server::orderBy('name')->get();$technicians = Employee::where('status', 'active')->orderBy('name')->get();

        return view('clients.edit', compact('client', 'packages', 'pops', 'servers', 'technicians'));
    }

    public function update(UpdateClientRequest $request, Client$client): RedirectResponse
    {
        $data =$request->validated();
        $data['is_waiver'] =$request->boolean('is_waiver');
        if (! empty($data['pppoe_password'])) {
            $data['pppoe_password_encrypted'] =$data['pppoe_password'];
        }
        unset($data['pppoe_password']);

        if (($data['status'] ?? $client->status) === 'left' && ! $client->left_at) {$data['left_at'] = now()->toDateString();
        } elseif (($data['status'] ?? $client->status) !== 'left') {$data['left_at'] = null;
            $data['left_reason'] = null;
        }

        $client->update($data);

        if ($client->user) {$client->user->update([
                'name' => $client->name,
                'phone' => $client->phone,
                'status' => $client->status === 'left' ? 'inactive' : 'active',
            ]);
        }

        ActivityLogger::log('client.updated', "Updated client {$client->customer_id} ({$client->name})", $client);

        return redirect()->route('clients.show', $client)
            ->with('success', "Client {$client->customer_id} updated successfully.");
    }

    public function destroy(Request $request, Client$client): RedirectResponse
    {
        $mode =$request->string('mode', 'archive')->toString();
        if ($mode === 'delete' && $client->invoices()->count() === 0 &&$client->payments()->count() === 0) {
            $cid =$client->customer_id;
            $client->delete();
            ActivityLogger::log('client.deleted', "Permanently deleted client {$cid}");

            return redirect()->route('clients.index')->with('success', "Client {$cid} deleted.");
        }

        $client->update([
            'status' => 'left',
            'left_at' => now()->toDateString(),
            'left_reason' => $request->string('left_reason', 'Archived by administrator')->toString(),
        ]);
        $client->subscriptions()->where('status', 'active')->update(['status' => 'cancelled']);
        if ($client->user) {$client->user->update(['status' => 'inactive']);
        }

        ActivityLogger::log('client.archived', "Archived client {$client->customer_id} to Left Clients", $client);

        return redirect()->route('clients.index')->with('success', "Client {$client->customer_id} marked as Left Client.");
    }
}
