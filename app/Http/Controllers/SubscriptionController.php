<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Package;
use App\Models\Subscription;
use App\Services\ActivityLogger;
use App\Services\SubscriptionService;
use App\Services\TariffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SubscriptionController extends Controller
{
    public function __construct(
        protected SubscriptionService $subscriptionService,
        protected TariffService $tariffService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $popId = $isPopUser ? ($user->activePop()?->id ?? 0) : null;

        $query = Subscription::with(['client', 'package']);
        if ($isPopUser) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id', $popId));
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($search = $request->string('search')->trim()->toString()) {
            $query->whereHas('client', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")->orWhere('customer_id', 'like', "%{$search}%");
            });
        }

        $subscriptions = $query->latest()->paginate(15)->withQueryString();

        return view('subscriptions.index', compact('subscriptions'));
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $clients = Client::with('activeSubscription.package')
            ->where('status', '!=', 'left')
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $activePop?->id ?? 0))
            ->orderBy('name')
            ->get();

        $packages = $isPopUser
            ? $this->tariffService->getPackagesForPop($activePop)
            : Package::where('status', 'active')->orderBy('monthly_price')->get();

        $selectedClientId = $request->integer('client_id');
        $selectedClient = $selectedClientId ? $clients->firstWhere('id', $selectedClientId) : null;

        return view('subscriptions.create', compact('clients', 'packages', 'selectedClientId', 'selectedClient', 'activePop'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'package_id' => ['required', 'exists:packages,id'],
            'start_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'quarterly', 'yearly'])],
            'agreed_price' => ['nullable', 'numeric', 'min:0'],
            'auto_renew' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $client = Client::with('pop')->findOrFail($data['client_id']);
        $user = $request->user();
        if ($user?->isPopUser() && (int) $client->pop_id !== (int) ($user->activePop()?->id ?? 0)) {
            abort(403, 'You can only manage subscriptions for your own POP clients.');
        }

        $package = Package::findOrFail($data['package_id']);
        $sub = $this->subscriptionService->assignSubscription($client, $package, $data, $user);

        return redirect()->route('subscriptions.index')
            ->with('success', "Subscription #{$sub->id} assigned to {$client->name} ({$package->name}).");
    }

    public function renew(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = $request->user();
        if ($user?->isPopUser() && (int) $subscription->client?->pop_id !== (int) ($user->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized subscription access.');
        }

        $this->subscriptionService->renewSubscription($subscription, $user);

        return back()->with('success', "Subscription #{$subscription->id} renewed until {$subscription->expiry_date->format('d M Y')}.");
    }

    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $user = $request->user();
        if ($user?->isPopUser() && (int) $subscription->client?->pop_id !== (int) ($user->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized subscription access.');
        }

        $subscription->update(['status' => 'cancelled']);
        ActivityLogger::log('subscription.cancelled', "Cancelled subscription #{$subscription->id}", $subscription);

        return back()->with('success', "Subscription #{$subscription->id} cancelled.");
    }
}
