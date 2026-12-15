<?php

namespace App\Http\Controllers;

use App\Models\CustomerRequest;
use App\Models\Package;
use App\Models\Pop;
use App\Models\Server;
use App\Services\ActivityLogger;
use App\Services\ClientService;
use App\Services\TariffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerRequestController extends Controller
{
    public function __construct(
        protected ClientService $clientService,
        protected TariffService $tariffService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $query = CustomerRequest::with(['pop', 'package', 'reviewer', 'convertedClient']);
        if ($isPopUser) {
            $query->where('pop_id', $activePop?->id ?? 0);
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('area', 'like', "%{$search}%");
            });
        }

        $requests = $query->latest()->paginate(15)->withQueryString();
        $packages = $isPopUser
            ? $this->tariffService->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();
        $servers = Server::where('is_enabled', true)
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $activePop?->id ?? 0))
            ->orderBy('name')->get();

        return view('requests.index', compact('requests', 'packages', 'pops', 'servers'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $packages = $isPopUser
            ? $this->tariffService->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();

        return view('requests.create', compact('packages', 'pops'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'connection_type' => ['required', 'in:PPPoE,Static IP,Hotspot'],
            'preferred_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->user()?->isPopUser()) {
            $data['pop_id'] = $request->user()->activePop()?->id;
        }

        $count = (CustomerRequest::max('id') ?? 0) + 1;
        $prefix = 'REQ-'.now()->format('Y').'-';
        while (CustomerRequest::where('request_number', $prefix.str_pad((string) $count, 3, '0', STR_PAD_LEFT))->exists()) {
            $count++;
        }
        $data['request_number'] = $prefix.str_pad((string) $count, 3, '0', STR_PAD_LEFT);
        $data['status'] = 'pending';

        $customerRequest = CustomerRequest::create($data);
        ActivityLogger::log('request.created', "Created new connection request {$customerRequest->request_number} for {$customerRequest->name}", $customerRequest);

        return redirect()->route('requests.index')->with('success', "Connection request {$customerRequest->request_number} submitted.");
    }

    public function approve(Request $request, CustomerRequest $customerRequest): RedirectResponse
    {
        if ($request->user()?->isPopUser() && (int) $customerRequest->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized connection request.');
        }

        if ($customerRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be approved.');
        }

        $extra = $request->validate([
            'pop_id' => ['nullable', 'exists:pops,id'],
            'package_id' => ['required', 'exists:packages,id'],
            'server_id' => ['nullable', 'exists:servers,id'],
            'pppoe_username' => ['nullable', 'string', 'max:80', 'unique:clients,pppoe_username'],
            'pppoe_password' => ['nullable', 'string', 'max:100'],
            'create_portal_account' => ['nullable', 'boolean'],
        ]);

        if ($request->user()?->isPopUser()) {
            $extra['pop_id'] = $request->user()->activePop()?->id;
        }

        $client = $this->clientService->approveRequest($customerRequest, $extra, $request->user());

        return redirect()->route('clients.show', $client)
            ->with('success', "Request {$customerRequest->request_number} approved and client {$client->customer_id} created.");
    }

    public function reject(Request $request, CustomerRequest $customerRequest): RedirectResponse
    {
        if ($request->user()?->isPopUser() && (int) $customerRequest->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized connection request.');
        }
        if ($customerRequest->status !== 'pending') {
            return back()->with('error', 'Only pending requests can be rejected.');
        }

        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:255'],
        ]);

        $this->clientService->rejectRequest($customerRequest, $data['rejection_reason'], $request->user());

        return back()->with('success', "Request {$customerRequest->request_number} rejected.");
    }
}
