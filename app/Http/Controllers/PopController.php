<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Server;
use App\Models\Setting;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\TariffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PopController extends Controller
{
    public function __construct(protected TariffService $tariffService) {}

    public function index(Request $request): View
    {
        $currentUser = $request->user();
        $isPopUser = $currentUser?->isPopUser() ?? false;
        $activePop = $isPopUser ? $currentUser->activePop() : null;

        $activeTab = $request->string('tab')->toString() ?: ($isPopUser ? 'pop-list' : 'zone');

        $popQuery = Pop::with(['user', 'server'])->withCount([
            'clients as running_clients_count' => fn ($q) => $q->where('status', '!=', 'left'),
            'clients as enabled_clients_count' => fn ($q) => $q->where('status', 'active'),
            'clients as disabled_clients_count' => fn ($q) => $q->whereIn('status', ['inactive', 'suspended']),
            'clients as left_clients_count' => fn ($q) => $q->where('status', 'left'),
            'clients',
            'servers',
            'employees',
        ]);

        if ($isPopUser) {
            $popQuery->where('id', $activePop?->id ?? 0);
        } else {
            if ($popType = $request->string('pop_type')->toString()) {
                $popQuery->where('pop_type', $popType);
            }
            if ($loginStatus = $request->string('login_status')->toString()) {
                $popQuery->where('is_locked', $loginStatus === 'locked');
            }
            if (($clientEnabled = $request->string('client_enabled')->toString()) !== '') {
                $popQuery->where('client_enabled', $clientEnabled === '1');
            }
            if ($popStatus = $request->string('status')->toString()) {
                $popQuery->where('status', $popStatus);
            }
            if ($fromDate = $request->string('from_date')->toString()) {
                $popQuery->whereDate('created_at', '>=', $fromDate);
            }
            if ($toDate = $request->string('to_date')->toString()) {
                $popQuery->whereDate('created_at', '<=', $toDate);
            }
            if ($search = $request->string('search')->trim()->toString()) {
                $popQuery->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('company_name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('area', 'like', "%{$search}%")
                        ->orWhere('tariff_name', 'like', "%{$search}%");
                });
            }
        }

        $perPage = in_array((int) $request->get('per_page'), [15, 25, 50, 100], true) ? (int) $request->get('per_page') : 25;
        $pops = $popQuery->orderBy('code')->paginate($perPage)->withQueryString();

        $allPopsQuery = Pop::with(['user', 'server'])->withCount(['clients', 'servers'])->orderBy('name');
        if ($isPopUser) {
            $allPopsQuery->where('id', $activePop?->id ?? 0);
        }
        $allPops = $allPopsQuery->get();

        $packages = Package::orderBy('monthly_price')->get();
        $servers = Server::orderBy('name')->get();

        // Independent Configuration Zones (separate from POPs)
        $zoneRow = Setting::where('key', 'config_zones_list')->first();
        $configZones = $zoneRow && $zoneRow->value ? (json_decode($zoneRow->value, true) ?: []) : [
            ['name' => 'DARUSALAM', 'details' => ''],
            ['name' => 'MIRPUR-1', 'details' => 'সেকশন-১, ওয়াপদা কলোনী, ব্লক-এ, ব্লক-বি, ব্লক-সি, উত্তর বিশিল, প্রিয়াংকা হাউজিং'],
            ['name' => 'KALLYANPUR', 'details' => ''],
        ];

        // Independent Configuration Sub Zones (separate from POPs)
        $subZoneRow = Setting::where('key', 'config_sub_zones_list')->first();
        $configSubZones = $subZoneRow && $subZoneRow->value ? (json_decode($subZoneRow->value, true) ?: []) : [
            ['zone' => 'MIRPUR-1', 'name' => 'Section-1 Block-A', 'details' => 'Road 1 to 10'],
            ['zone' => 'MIRPUR-1', 'name' => 'Uttar Bishil', 'details' => 'Main Road'],
            ['zone' => 'KALLYANPUR', 'name' => 'Notun Bazar', 'details' => ''],
        ];

        // Independent POP Packages
        $popPkgRow = Setting::where('key', 'pop_custom_packages')->first();
        $popPackages = $popPkgRow && $popPkgRow->value ? (json_decode($popPkgRow->value, true) ?: []) : [
            ['name' => 'Reference/Free', 'bandwidth_mb' => 3, 'details' => '2AM-8PM- 3Mbps Internet 6Mbps Facebook 30Mbps YouTube BDIX-30Mbps'],
            ['name' => 'EXTREME P7 (2000)', 'bandwidth_mb' => 45, 'details' => '2AM-8PM- 45Mbps Internet 55Mbps Facebook 100Mbps YouTube BDIX-100Mbps'],
            ['name' => 'Starter P1 (500)', 'bandwidth_mb' => 5, 'details' => '2AM-8PM- 5Mbps Internet 10Mbps Facebook 50Mbps YouTube BDIX-50Mbps'],
        ];

        $nextNum = (int) (Pop::max('id') ?? 0) + 1;
        do {
            $nextPopCode = str_pad((string) $nextNum, 4, '0', STR_PAD_LEFT);
            $nextNum++;
        } while (Pop::where('code', $nextPopCode)->exists());

        $distRow = Setting::where('key', 'config_list_district')->first();
        $districts = $distRow && $distRow->value ? (json_decode($distRow->value, true) ?: []) : [
            ['name' => 'DHAKA'], ['name' => 'GAZIPUR'], ['name' => 'NARAYANGANJ'],
        ];
        $upzRow = Setting::where('key', 'config_list_upazila')->first();
        $upazilas = $upzRow && $upzRow->value ? (json_decode($upzRow->value, true) ?: []) : [
            ['name' => 'Mirpur', 'code' => 'DHAKA'], ['name' => 'Uttara', 'code' => 'DHAKA'], ['name' => 'Savar', 'code' => 'DHAKA'],
        ];

        $tariffs = $this->tariffService->getTariffs();
        if (empty($tariffs)) {
            $defaultItems = $packages->map(fn (Package $pkg) => [
                'package_id' => $pkg->id,
                'package' => $pkg->name,
                'server' => $servers->first()?->name ?? 'Main-Core',
                'protocol' => 'PPPoE',
                'profile' => $pkg->mikrotik_profile ?: Str::slug($pkg->name),
                'rate' => (float) $pkg->monthly_price,
                'validity' => (int) ($pkg->validity_days ?: 30),
                'min_days' => 1,
            ])->values()->all();

            $tariffs = [
                [
                    'id' => 1,
                    'name' => 'CHAHAT',
                    'assigned_pops' => $allPops->pluck('name')->implode(', ') ?: 'All POPs',
                    'packages_summary' => $packages->pluck('name')->implode(', '),
                    'server_name' => $servers->first()?->name ?? 'Main-Core',
                    'profiles_summary' => $packages->pluck('mikrotik_profile')->filter()->implode(', '),
                    'created_on' => now()->format('d M Y'),
                    'created_by' => $currentUser?->name ?? 'admin',
                    'tariff_type' => 'Custom',
                    'items' => $defaultItems,
                ],
            ];
            $this->tariffService->saveTariffs($tariffs);
        }

        $fundRow = Setting::where('key', 'pop_funding_history')->first();
        $fundHistory = $fundRow && $fundRow->value ? (json_decode($fundRow->value, true) ?: []) : [];
        if ($isPopUser && $activePop) {
            $fundHistory = array_values(array_filter($fundHistory, function ($fh) use ($activePop) {
                return (int) ($fh['pop_id'] ?? 0) === $activePop->id
                    || ($fh['reseller_name'] ?? '') === $activePop->name;
            }));
        }

        $noticeRow = Setting::where('key', 'pop_notices_list')->first();
        $popNotices = $noticeRow && $noticeRow->value ? (json_decode($noticeRow->value, true) ?: []) : [
            [
                'target' => 'All POPs',
                'title' => 'Monthly Bandwidth & Wallet Settlement Reminder',
                'message' => 'All POP operators are requested to maintain minimum wallet balance before the 10th of each month.',
                'date' => now()->format('d M Y'),
            ],
        ];

        $pgwQuery = Payment::with(['client.pop', 'invoice'])->latest('payment_date');
        if ($isPopUser) {
            $pgwQuery->whereHas('client', fn ($q) => $q->where('pop_id', $activePop?->id ?? 0));
        }
        $pgwPayments = $pgwQuery->take(50)->get();

        // Billing & Settlement summary per POP driven by assigned Tariff
        $popSettlements = $allPops->mapWithKeys(function (Pop $p) use ($fundHistory) {
            $collected = (float) Payment::whereHas('client', fn ($q) => $q->where('pop_id', $p->id))->sum('amount');
            $tariffBilled = collect($fundHistory)
                ->filter(fn ($fh) => ((int) ($fh['pop_id'] ?? 0) === $p->id || ($fh['reseller_name'] ?? '') === $p->name) && (float) ($fh['fund_amount'] ?? 0) < 0)
                ->sum(fn ($fh) => abs((float) ($fh['fund_amount'] ?? 0)));

            return [$p->id => [
                'collected' => $collected,
                'tariff_name' => $p->tariff_name ?: 'Default',
                'tariff_billed' => $tariffBilled,
                'commission_percent' => 0,
                'pop_share' => max(0, $collected - $tariffBilled),
                'admin_share' => $tariffBilled,
                'wallet_balance' => (float) $p->wallet_balance,
            ]];
        });

        $popStats = [
            'total_pops' => $isPopUser ? ($activePop ? 1 : 0) : Pop::count(),
            'total_pop_clients' => Client::when($isPopUser, fn ($q) => $q->where('pop_id', $activePop?->id ?? 0), fn ($q) => $q->whereNotNull('pop_id'))
                ->where('status', '!=', 'left')->count(),
            'online_pop_clients' => Client::when($isPopUser, fn ($q) => $q->where('pop_id', $activePop?->id ?? 0), fn ($q) => $q->whereNotNull('pop_id'))
                ->where('status', 'active')->count(),
        ];

        return view('pops.index', compact(
            'pops',
            'allPops',
            'packages',
            'popPackages',
            'configZones',
            'configSubZones',
            'servers',
            'districts',
            'upazilas',
            'nextPopCode',
            'tariffs',
            'fundHistory',
            'popNotices',
            'pgwPayments',
            'popSettlements',
            'popStats',
            'activeTab',
            'isPopUser',
            'activePop'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;

        // A. Configuration -> Zone
        if ($request->input('pop_action') === 'save_cfg_zone') {
            abort_if($isPopUser, 403, 'Only Admin can modify global zones.');
            $row = Setting::where('key', 'config_zones_list')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            if (empty($list) && $request->has('seed_zones')) {
                $list = json_decode((string) $request->input('seed_zones'), true) ?: [];
            }

            $item = [
                'name' => strtoupper(trim((string) $request->input('zone_name'))),
                'details' => trim((string) $request->input('zone_details', '')),
            ];

            $editIdx = $request->input('edit_zone_index');
            if ($editIdx !== null && $editIdx !== '' && isset($list[(int) $editIdx])) {
                $list[(int) $editIdx] = $item;
            } else {
                $list[] = $item;
            }

            Setting::updateOrCreate(['key' => 'config_zones_list'], ['group' => 'configuration', 'value' => json_encode(array_values($list))]);

            return redirect()->route('pops.index')->with('success', 'Zone saved successfully.');
        }

        if ($request->input('pop_action') === 'delete_cfg_zone') {
            abort_if($isPopUser, 403, 'Only Admin can delete global zones.');
            $row = Setting::where('key', 'config_zones_list')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            if (empty($list) && $request->has('seed_zones')) {
                $list = json_decode((string) $request->input('seed_zones'), true) ?: [];
            }
            $delIdx = (int) $request->input('delete_zone_index');
            if (isset($list[$delIdx])) {
                array_splice($list, $delIdx, 1);
                Setting::updateOrCreate(['key' => 'config_zones_list'], ['group' => 'configuration', 'value' => json_encode(array_values($list))]);
            }

            return redirect()->route('pops.index')->with('success', 'Zone deleted.');
        }

        // B. Configuration -> Sub Zone
        if ($request->input('pop_action') === 'save_cfg_sub_zone') {
            abort_if($isPopUser, 403, 'Only Admin can modify global sub zones.');
            $row = Setting::where('key', 'config_sub_zones_list')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            if (empty($list) && $request->has('seed_sub_zones')) {
                $list = json_decode((string) $request->input('seed_sub_zones'), true) ?: [];
            }

            $item = [
                'zone' => strtoupper(trim((string) $request->input('parent_zone', 'GENERAL'))),
                'name' => trim((string) $request->input('sub_zone_name')),
                'details' => trim((string) $request->input('sub_zone_details', '')),
            ];

            $editIdx = $request->input('edit_sub_zone_index');
            if ($editIdx !== null && $editIdx !== '' && isset($list[(int) $editIdx])) {
                $list[(int) $editIdx] = $item;
            } else {
                $list[] = $item;
            }

            Setting::updateOrCreate(['key' => 'config_sub_zones_list'], ['group' => 'configuration', 'value' => json_encode(array_values($list))]);

            return redirect()->route('pops.index', ['tab' => 'sub-zone'])->with('success', 'Sub Zone saved successfully.');
        }

        if ($request->input('pop_action') === 'delete_cfg_sub_zone') {
            abort_if($isPopUser, 403, 'Only Admin can delete global sub zones.');
            $row = Setting::where('key', 'config_sub_zones_list')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            if (empty($list) && $request->has('seed_sub_zones')) {
                $list = json_decode((string) $request->input('seed_sub_zones'), true) ?: [];
            }
            $delIdx = (int) $request->input('delete_sub_zone_index');
            if (isset($list[$delIdx])) {
                array_splice($list, $delIdx, 1);
                Setting::updateOrCreate(['key' => 'config_sub_zones_list'], ['group' => 'configuration', 'value' => json_encode(array_values($list))]);
            }

            return redirect()->route('pops.index', ['tab' => 'sub-zone'])->with('success', 'Sub Zone deleted.');
        }

        // C. POP -> Package
        if ($request->input('pop_action') === 'save_pop_package') {
            abort_if($isPopUser, 403, 'Only Admin can modify POP package templates.');
            $row = Setting::where('key', 'pop_custom_packages')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            if (empty($list) && $request->has('seed_pop_packages')) {
                $list = json_decode((string) $request->input('seed_pop_packages'), true) ?: [];
            }
            $pkgItem = [
                'name' => trim((string) $request->input('pop_pkg_name')),
                'bandwidth_mb' => (int) $request->input('pop_pkg_bw', 5),
                'details' => trim((string) $request->input('pop_pkg_details', '')),
            ];
            $editIdx = $request->input('edit_pkg_index');
            if ($editIdx !== null && $editIdx !== '' && isset($list[(int) $editIdx])) {
                $list[(int) $editIdx] = $pkgItem;
            } else {
                array_unshift($list, $pkgItem);
            }
            Setting::updateOrCreate(['key' => 'pop_custom_packages'], ['group' => 'pop', 'value' => json_encode(array_values($list))]);

            return redirect()->route('pops.index', ['tab' => 'pop-package'])->with('success', 'POP Package saved.');
        }

        if ($request->input('pop_action') === 'delete_pop_package') {
            abort_if($isPopUser, 403, 'Only Admin can delete POP package templates.');
            $row = Setting::where('key', 'pop_custom_packages')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            $delIdx = (int) $request->input('delete_pkg_index');
            if (isset($list[$delIdx])) {
                array_splice($list, $delIdx, 1);
                Setting::updateOrCreate(['key' => 'pop_custom_packages'], ['group' => 'pop', 'value' => json_encode(array_values($list))]);
            }

            return redirect()->route('pops.index', ['tab' => 'pop-package'])->with('success', 'POP Package deleted.');
        }

        // D. POP -> Tariff Config (Custom / Date To Date, Package Rate, Validity Days, Min Activation Days, Server)
        if ($request->input('pop_action') === 'save_tariff') {
            abort_if($isPopUser, 403, 'Only Admin can modify Tariff configurations.');
            $tariffs = $this->tariffService->getTariffs();
            $tName = strtoupper(trim((string) $request->input('tariff_name', 'NEW TARIFF')));
            $defaultServerName = trim((string) $request->input('server_name', 'Main-Core')) ?: 'Main-Core';

            $pkgIds = $request->input('pkg_ids', []);
            $pkgEnabled = $request->input('pkg_enabled', []);
            $pkgNames = $request->input('pkg_names', []);
            $pkgServers = $request->input('pkg_servers', []);
            $pkgRates = $request->input('pkg_rates', []);
            $pkgProfiles = $request->input('pkg_profiles', []);
            $pkgProtocols = $request->input('pkg_protocols', []);
            $pkgValidities = $request->input('pkg_validities', []);
            $pkgMinDays = $request->input('pkg_min_days', []);

            $items = [];
            $pkgSummary = [];
            $profSummary = [];
            $serverNamesUsed = [];
            $hasExplicitToggle = ! empty($pkgEnabled);

            foreach ($pkgNames as $idx => $pName) {
                if (! $pName) {
                    continue;
                }
                $pkgId = isset($pkgIds[$idx]) && is_numeric($pkgIds[$idx]) ? (int) $pkgIds[$idx] : null;
                if ($hasExplicitToggle && ! in_array((string) ($pkgId ?? $idx), array_map('strval', $pkgEnabled), true)) {
                    continue;
                }

                $rate = isset($pkgRates[$idx]) && is_numeric($pkgRates[$idx]) ? (float) $pkgRates[$idx] : 0.0;
                $itemServer = trim((string) ($pkgServers[$idx] ?? '')) ?: $defaultServerName;
                $prof = trim((string) ($pkgProfiles[$idx] ?? '')) ?: (strtolower(Str::slug($tName)).'-'.(int) $rate.'tk');
                $protocol = strtoupper(trim((string) ($pkgProtocols[$idx] ?? 'PPPOE'))) ?: 'PPPOE';
                $validity = max(1, (int) ($pkgValidities[$idx] ?? 30));
                $minDays = isset($pkgMinDays[$idx]) && is_numeric($pkgMinDays[$idx]) ? max(0, (int) $pkgMinDays[$idx]) : 1;

                $items[] = [
                    'package_id' => $pkgId,
                    'package' => $pName,
                    'server' => $itemServer,
                    'protocol' => $protocol,
                    'profile' => $prof,
                    'rate' => $rate,
                    'validity' => $validity,
                    'min_days' => $minDays,
                ];
                $pkgSummary[] = $pName.' (৳'.number_format($rate, 0).')';
                $profSummary[] = $prof;
                $serverNamesUsed[] = $itemServer;
            }

            $uniqueServers = array_values(array_unique(array_filter($serverNamesUsed)));
            $serverSummary = ! empty($uniqueServers) ? implode(', ', $uniqueServers) : $defaultServerName;
            $assignedPops = Pop::where('tariff_name', $tName)->pluck('name')->implode(', ') ?: 'Available for POPs';
            $editIdx = $request->input('edit_tariff_index');

            $tariffPayload = [
                'id' => ($editIdx !== null && $editIdx !== '' && isset($tariffs[(int) $editIdx]))
                    ? ($tariffs[(int) $editIdx]['id'] ?? ((int) $editIdx + 1))
                    : (count($tariffs) + 1),
                'name' => $tName,
                'assigned_pops' => $assignedPops,
                'packages_summary' => implode(', ', $pkgSummary),
                'server_name' => $serverSummary,
                'profiles_summary' => implode(', ', $profSummary),
                'created_on' => now()->format('d M Y'),
                'created_by' => $user?->name ?? 'admin',
                'tariff_type' => $request->input('tariff_type', 'Custom'),
                'items' => $items,
            ];

            if ($editIdx !== null && $editIdx !== '' && isset($tariffs[(int) $editIdx])) {
                $oldName = $tariffs[(int) $editIdx]['name'] ?? null;
                $tariffs[(int) $editIdx] = $tariffPayload;
                if ($oldName && $oldName !== $tName) {
                    Pop::where('tariff_name', $oldName)->update(['tariff_name' => $tName]);
                }
            } else {
                $tariffs[] = $tariffPayload;
            }

            $this->tariffService->saveTariffs($tariffs);
            ActivityLogger::log('tariff.saved', "Saved tariff '{$tName}' with ".count($items).' package rule(s)');

            return redirect()->route('pops.index', ['tab' => 'tariff-config'])->with('success', "Tariff '{$tName}' saved with ".count($items).' package rule(s).');
        }

        if ($request->input('pop_action') === 'delete_tariff') {
            abort_if($isPopUser, 403, 'Only Admin can delete Tariffs.');
            $tariffs = $this->tariffService->getTariffs();
            $delIdx = (int) $request->input('tariff_index');
            if (isset($tariffs[$delIdx])) {
                array_splice($tariffs, $delIdx, 1);
                $this->tariffService->saveTariffs($tariffs);
            }

            return redirect()->route('pops.index', ['tab' => 'tariff-config'])->with('success', 'Tariff deleted.');
        }

        // E. POP -> Funding & Notice
        if ($request->input('pop_action') === 'give_fund') {
            abort_if($isPopUser, 403, 'Only Admin can credit POP funds.');
            $data = $request->validate([
                'pop_id' => ['required', 'exists:pops,id'],
                'fund_amount' => ['required', 'numeric', 'min:1'],
                'payment_by' => ['nullable', 'string', 'max:50'],
            ]);

            $popObj = Pop::findOrFail($data['pop_id']);
            $amount = round((float) $data['fund_amount'], 2);

            DB::transaction(function () use ($popObj, $amount, $data, $user) {
                $popObj->increment('wallet_balance', $amount);

                $row = Setting::where('key', 'pop_funding_history')->first();
                $funds = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
                array_unshift($funds, [
                    'pop_id' => $popObj->id,
                    'reseller_name' => $popObj->name,
                    'invoice_no' => 'FND-'.now()->format('ymdHis'),
                    'fund_amount' => $amount,
                    'payment' => $amount,
                    'commission_percent' => $popObj->effectiveCommissionPercent(),
                    'funding_date' => now()->format('d/m/Y'),
                    'given_by' => $user?->username ?? 'admin',
                    'received_by' => $data['payment_by'] ?? 'Cash',
                ]);
                Setting::updateOrCreate(['key' => 'pop_funding_history'], ['group' => 'pop', 'value' => json_encode($funds)]);

                ActivityLogger::log('pop.funded', "Credited ৳{$amount} to POP {$popObj->name}", $popObj);
            });

            return redirect()->route('pops.index', ['tab' => 'pop-funding'])->with('success', "Credited ৳{$amount} to {$popObj->name}.");
        }

        if ($request->input('pop_action') === 'save_notice') {
            abort_if($isPopUser, 403, 'Only Admin can publish POP notices.');
            $row = Setting::where('key', 'pop_notices_list')->first();
            $notices = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            array_unshift($notices, [
                'target' => $request->input('target_pop', 'All POPs'),
                'title' => $request->input('notice_title', 'Announcement'),
                'message' => $request->input('notice_message', ''),
                'date' => now()->format('d M Y'),
            ]);
            Setting::updateOrCreate(['key' => 'pop_notices_list'], ['group' => 'pop', 'value' => json_encode($notices)]);

            return redirect()->route('pops.index', ['tab' => 'pop-notice'])->with('success', 'Notice published.');
        }

        // F. POP -> Add POP (creates POP record + POP User account + Permissions + User Percentage)
        abort_if($isPopUser, 403, 'POP users cannot create new POPs.');

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:pops,code'],
            'name' => ['nullable', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'area' => ['nullable', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:80'],
            'upazila' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'phone_secondary' => ['nullable', 'string', 'max:30'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'server_id' => ['nullable', 'exists:servers,id'],
            'pop_prefix' => ['nullable', 'string', 'max:30'],
            'set_prefix_in_username' => ['nullable', 'boolean'],
            'pop_type' => ['nullable', Rule::in(['Prepaid', 'Postpaid'])],
            'tariff_name' => ['nullable', 'string', 'max:100'],
            'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wallet_balance' => ['nullable', 'numeric', 'min:0'],
            'min_recharge' => ['nullable', 'numeric', 'min:0'],
            'min_balance' => ['nullable', 'numeric', 'min:0'],
            'can_disable_clients' => ['nullable', 'boolean'],
            'pop_logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'capacity_gbps' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', Rule::in(['active', 'maintenance', 'inactive'])],
            'pop_username' => ['nullable', 'string', 'max:80', 'unique:users,username'],
            'pop_password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'full_permission' => ['nullable', 'boolean'],
            'pop_menus' => ['nullable', 'array'],
            'pop_menus.*' => ['string', 'max:60'],
        ]);

        $code = trim((string) ($validated['code'] ?? '')) ?: str_pad((string) ((Pop::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
        $name = trim((string) ($validated['name'] ?? '')) ?: 'POP-'.$code;
        $area = trim((string) ($validated['area'] ?? ($validated['upazila'] ?? ''))) ?: 'Dhaka';
        $fullPerm = $request->boolean('full_permission');
        $menus = $fullPerm ? Pop::MENU_LIST : array_values(array_unique($validated['pop_menus'] ?? []));
        $logoPath = $request->hasFile('pop_logo')
            ? $request->file('pop_logo')->store('pop_logos', 'public')
            : null;

        $pop = DB::transaction(function () use ($validated, $request, $code, $name, $area, $fullPerm, $menus, $logoPath) {
            $tariffName = $validated['tariff_name'] ?? 'CHAHAT';
            $pop = Pop::create([
                'server_id' => $validated['server_id'] ?? null,
                'code' => $code,
                'pop_prefix' => $validated['pop_prefix'] ?? null,
                'set_prefix_in_username' => $request->boolean('set_prefix_in_username'),
                'pop_type' => $validated['pop_type'] ?? 'Prepaid',
                'tariff_name' => $tariffName,
                'commission_percent' => (float) ($validated['commission_percent'] ?? 0),
                'wallet_balance' => (float) ($validated['wallet_balance'] ?? 0),
                'min_recharge' => (float) ($validated['min_recharge'] ?? 5),
                'min_balance' => (float) ($validated['min_balance'] ?? 0),
                'name' => $name,
                'company_name' => $validated['company_name'] ?? $name,
                'area' => $area,
                'district' => $validated['district'] ?? null,
                'upazila' => $validated['upazila'] ?? null,
                'address' => $validated['address'] ?? null,
                'logo_path' => $logoPath,
                'contact_person' => $validated['contact_person'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'phone_secondary' => $validated['phone_secondary'] ?? null,
                'nid_number' => $validated['nid_number'] ?? null,
                'email' => $validated['email'] ?? null,
                'upstream_provider' => $request->input('upstream_provider', 'Main ISP Core'),
                'capacity_gbps' => (float) ($validated['capacity_gbps'] ?? 10),
                'status' => $validated['status'] ?? 'active',
                'client_enabled' => true,
                'can_disable_clients' => $request->has('can_disable_clients') ? $request->boolean('can_disable_clients') : true,
                'fund_start' => true,
                'is_locked' => false,
                'full_permission' => $fullPerm,
                'pop_menus' => $menus,
                'notes' => json_encode([
                    'pop_type' => $validated['pop_type'] ?? 'Prepaid',
                    'tariff_name' => $tariffName,
                ]),
            ]);

            if (! empty($validated['pop_username']) || ! empty($validated['email'])) {
                $popRoleId = $this->ensurePopUserRoleId();
                $username = ! empty($validated['pop_username'])
                    ? $validated['pop_username']
                    : Str::slug($name, '_').'_'.$pop->id;
                $email = ! empty($validated['email'])
                    ? $validated['email']
                    : $username.'@pop.smartisp.local';

                $popUser = User::create([
                    'role_id' => $popRoleId,
                    'pop_id' => $pop->id,
                    'name' => $validated['contact_person'] ?? $name,
                    'username' => $username,
                    'email' => $email,
                    'phone' => $validated['phone'] ?? '01700000000',
                    'status' => 'active',
                    'password' => Hash::make(! empty($validated['pop_password']) ? $validated['pop_password'] : 'SmartISP@2026'),
                ]);

                $pop->update(['user_id' => $popUser->id]);
            }

            ActivityLogger::log('pop.created', "Created POP {$pop->code} ({$pop->name}) using tariff {$tariffName}", $pop);

            return $pop;
        });

        return redirect()->route('pops.index', ['tab' => 'pop-list'])->with('success', "POP {$pop->name} created with login & permissions.");
    }

    public function update(Request $request, Pop $pop): RedirectResponse
    {
        abort_if($request->user()?->isPopUser(), 403, 'Only Admin can modify POP settings and permissions.');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('pops', 'code')->ignore($pop->id)],
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['nullable', 'string', 'max:150'],
            'area' => ['required', 'string', 'max:120'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pop->user_id)],
            'server_id' => ['nullable', 'exists:servers,id'],
            'pop_type' => ['nullable', Rule::in(['Prepaid', 'Postpaid'])],
            'tariff_name' => ['nullable', 'string', 'max:100'],
            'commission_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wallet_balance' => ['nullable', 'numeric', 'min:0'],
            'capacity_gbps' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            'full_permission' => ['nullable', 'boolean'],
            'pop_menus' => ['nullable', 'array'],
            'pop_menus.*' => ['string', 'max:60'],
            'pop_username' => ['nullable', 'string', 'max:80', Rule::unique('users', 'username')->ignore($pop->user_id)],
            'pop_password' => ['nullable', 'string', 'min:6'],
        ]);

        DB::transaction(function () use ($request, $pop, $data) {
            $hasPermissionsPayload = $request->has('permissions_form') || $request->has('pop_menus') || $request->has('full_permission');
            $fullPerm = $hasPermissionsPayload ? $request->boolean('full_permission') : $pop->full_permission;
            $menus = $hasPermissionsPayload
                ? ($fullPerm ? Pop::MENU_LIST : array_values(array_unique($data['pop_menus'] ?? [])))
                : $pop->pop_menus;

            $isLocked = $request->has('permissions_form') ? $request->boolean('is_locked') : $pop->is_locked;
            $clientEnabled = $request->has('permissions_form') ? $request->boolean('client_enabled', true) : $pop->client_enabled;
            $fundStart = $request->has('permissions_form') ? $request->boolean('fund_start', true) : $pop->fund_start;

            $pop->update([
                'code' => $data['code'],
                'name' => $data['name'],
                'company_name' => $data['company_name'] ?? ($pop->company_name ?: $data['name']),
                'area' => $data['area'],
                'contact_person' => $data['contact_person'] ?? $pop->contact_person,
                'phone' => $data['phone'] ?? $pop->phone,
                'email' => $data['email'] ?? $pop->email,
                'server_id' => array_key_exists('server_id', $data) ? $data['server_id'] : $pop->server_id,
                'pop_type' => $data['pop_type'] ?? $pop->pop_type,
                'tariff_name' => $data['tariff_name'] ?? $pop->tariff_name,
                'commission_percent' => array_key_exists('commission_percent', $data) && $data['commission_percent'] !== null
                    ? (float) $data['commission_percent']
                    : $pop->commission_percent,
                'wallet_balance' => array_key_exists('wallet_balance', $data) && $data['wallet_balance'] !== null
                    ? (float) $data['wallet_balance']
                    : $pop->wallet_balance,
                'capacity_gbps' => $data['capacity_gbps'] ?? $pop->capacity_gbps,
                'status' => $data['status'],
                'client_enabled' => $clientEnabled,
                'fund_start' => $fundStart,
                'is_locked' => $isLocked,
                'full_permission' => $fullPerm,
                'pop_menus' => $menus,
            ]);

            if ($pop->user) {
                $userUpdates = [
                    'name' => $pop->contact_person ?: $pop->name,
                    'phone' => $pop->phone ?: $pop->user->phone,
                    'status' => $isLocked ? 'inactive' : 'active',
                ];
                if (! empty($data['pop_username'])) {
                    $userUpdates['username'] = $data['pop_username'];
                }
                if (! empty($data['email'])) {
                    $userUpdates['email'] = $data['email'];
                }
                if (! empty($data['pop_password'])) {
                    $userUpdates['password'] = Hash::make($data['pop_password']);
                }
                $pop->user->update($userUpdates);
            } elseif (! empty($data['pop_username'])) {
                $popRoleId = $this->ensurePopUserRoleId();
                $popUser = User::create([
                    'role_id' => $popRoleId,
                    'pop_id' => $pop->id,
                    'name' => $pop->contact_person ?: $pop->name,
                    'username' => $data['pop_username'],
                    'email' => $data['email'] ?: ($data['pop_username'].'@pop.smartisp.local'),
                    'phone' => $pop->phone ?: '01700000000',
                    'status' => $isLocked ? 'inactive' : 'active',
                    'password' => Hash::make($data['pop_password'] ?? 'SmartISP@2026'),
                ]);
                $pop->update(['user_id' => $popUser->id]);
            }

            ActivityLogger::log('pop.updated', "Updated POP {$pop->name} (Tariff: {$pop->tariff_name}, Full Perm: ".($fullPerm ? 'Yes' : 'No').')', $pop);
        });

        return back()->with('success', "POP {$pop->name} updated.");
    }

    protected function ensurePopUserRoleId(): int
    {
        $popRole = Role::firstOrCreate(
            ['name' => 'pop_user'],
            [
                'display_name' => 'POP Operator',
                'description' => 'Branch POP operator / reseller with scoped POP access and menu permissions',
            ]
        );

        if ($popRole->permissions()->count() === 0) {
            $permIds = Permission::whereIn('key', [
                'dashboard.view',
                'clients.view',
                'clients.manage',
                'packages.view',
                'subscriptions.manage',
                'invoices.view',
                'invoices.manage',
                'payments.record',
                'mikrotik.view',
                'tickets.view',
                'tickets.manage',
                'requests.manage',
                'pops.manage',
            ])->pluck('id')->all();
            if (! empty($permIds)) {
                $popRole->permissions()->syncWithoutDetaching($permIds);
            }
        }

        return (int) $popRole->id;
    }

    public function loginAs(Request $request, Pop $pop): RedirectResponse
    {
        $admin = $request->user();
        abort_if(! $admin || $admin->isPopUser(), 403, 'Only administrators can log into a POP account.');

        if ($pop->is_locked) {
            return back()->with('error', "POP {$pop->name} is currently locked. Unlock it before logging in.");
        }

        $popUser = $pop->user;
        if (! $popUser) {
            $popRoleId = $this->ensurePopUserRoleId();
            $baseUsername = Str::slug($pop->code ?: $pop->name, '_');
            $username = 'pop_'.strtolower($baseUsername);
            if (User::where('username', $username)->exists()) {
                $username .= '_'.$pop->id;
            }
            $popUser = User::create([
                'role_id' => $popRoleId,
                'pop_id' => $pop->id,
                'name' => $pop->contact_person ?: $pop->name,
                'username' => $username,
                'email' => $pop->email ?: ($username.'@pop.smartisp.local'),
                'phone' => $pop->phone ?: '01700000000',
                'status' => 'active',
                'password' => Hash::make('SmartISP@2026'),
            ]);
            $pop->update(['user_id' => $popUser->id]);
        } else {
            if (! $popUser->pop_id) {
                $popUser->update(['pop_id' => $pop->id]);
            }
            if ($popUser->status !== 'active') {
                $popUser->update(['status' => 'active']);
            }
        }

        session(['impersonator_id' => $admin->id]);
        ActivityLogger::log('pop.impersonate_login', "Admin {$admin->username} logged into POP {$pop->name} ({$popUser->username})", $pop, [], $admin);

        Auth::login($popUser);
        $request->session()->regenerate();

        return redirect()->route('dashboard')->with('success', "Logged into POP panel: {$pop->name} ({$popUser->username}).");
    }

    public function leaveImpersonation(Request $request): RedirectResponse
    {
        $impersonatorId = $request->session()->pull('impersonator_id');
        if (! $impersonatorId) {
            return redirect()->route('dashboard');
        }

        $admin = User::find($impersonatorId);
        if (! $admin) {
            Auth::logout();

            return redirect()->route('login');
        }

        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('pops.index', ['tab' => 'pop-list'])->with('success', "Returned to Admin account ({$admin->name}).");
    }

    public function toggleFlag(Request $request, Pop $pop): RedirectResponse
    {
        abort_if($request->user()?->isPopUser(), 403, 'Only Admin can toggle POP flags.');

        $data = $request->validate([
            'flag' => ['required', Rule::in(['is_locked', 'client_enabled', 'fund_start'])],
        ]);

        $flag = $data['flag'];
        $newVal = ! (bool) $pop->{$flag};
        $pop->update([$flag => $newVal]);

        if ($flag === 'is_locked' && $pop->user) {
            $pop->user->update(['status' => $newVal ? 'inactive' : 'active']);
        }

        ActivityLogger::log('pop.flag_toggled', "Toggled {$flag} for POP {$pop->name} to ".($newVal ? 'ON' : 'OFF'), $pop);

        return back()->with('success', "Updated {$flag} for {$pop->name}.");
    }

    public function destroy(Request $request, Pop $pop): RedirectResponse
    {
        abort_if($request->user()?->isPopUser(), 403, 'Only Admin can delete POPs.');

        if ($pop->clients()->exists() or $pop->servers()->exists()) {
            return back()->with('error', 'Cannot delete a POP with assigned clients or routers.');
        }

        $popUser = $pop->user;
        $pop->delete();
        if ($popUser && $popUser->hasRole('pop_user')) {
            $popUser->delete();
        }

        return back()->with('success', 'POP deleted.');
    }

    public function networkDiagram(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;

        $pops = Pop::with(['servers' => fn ($q) => $q->withCount('clients')])
            ->withCount('clients')
            ->when($isPopUser, fn ($q) => $q->where('id', $activePop?->id ?? 0))
            ->orderBy('code')
            ->get();

        return view('pops.diagram', compact('pops'));
    }
}
