<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pop;
use App\Models\Server;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PopController extends Controller
{
    public function index(Request $request): View
    {
        $activeTab =$request->string('tab')->toString() ?: 'zone';
        $pops = Pop::withCount(['clients', 'servers', 'employees'])->orderBy('code')->paginate(15)->withQueryString();$allPops = Pop::withCount(['clients', 'servers'])->orderBy('name')->get();
        $packages = Package::orderBy('monthly_price')->get();$servers = Server::orderBy('name')->get();

        // Separate POP Packages list (independent from Configuration -> Package)
        $popPkgRow = Setting::where('key', 'pop_custom_packages')->first();
        $popPackages =$popPkgRow && $popPkgRow->value ? (json_decode($popPkgRow->value, true) ?: []) : [
            ['name' => 'Reference/Free', 'bandwidth_mb' => 3, 'details' => '2AM-8PM- 3Mbps Internet 6Mbps Facebook 30Mbps YouTube BDIX-30Mbps'],
            ['name' => 'EXTREME P7 (2000)', 'bandwidth_mb' => 45, 'details' => '2AM-8PM- 45Mbps Internet 55Mbps Facebook 100Mbps YouTube BDIX-100Mbps'],
            ['name' => 'Ultra P7 (1500)', 'bandwidth_mb' => 35, 'details' => '2AM-8PM- 35Mbps Internet 45Mbps Facebook 100Mbps YouTube BDIX-100Mbps'],
            ['name' => 'Mega P6 (1200)', 'bandwidth_mb' => 25, 'details' => '2AM-8PM- 25Mbps Internet 35Mbps Facebook 70Mbps YouTube BDIX-70Mbps'],
            ['name' => 'Dimond P5 (1000)', 'bandwidth_mb' => 22, 'details' => '2AM-8PM- 22Mbps Internet 30Mbps Facebook 70Mbps YouTube BDIX-70Mbps'],
            ['name' => 'Gold P4 (800)', 'bandwidth_mb' => 15, 'details' => '2AM-8PM- 15Mbps Internet 20Mbps Facebook 50Mbps YouTube BDIX-60Mbps'],
            ['name' => 'Copper P3 (700)', 'bandwidth_mb' => 10, 'details' => '2AM-8PM- 10Mbps Internet 15Mbps Facebook 50Mbps YouTube BDIX-60Mbps'],
            ['name' => 'Silver P2 (600)', 'bandwidth_mb' => 6, 'details' => '2AM-8PM- 6Mbps Internet 12Mbps Facebook 50Mbps YouTube BDIX-50Mbps'],
            ['name' => 'Starter P1 (500)', 'bandwidth_mb' => 5, 'details' => '2AM-8PM- 5Mbps Internet 10Mbps Facebook 50Mbps YouTube BDIX-50Mbps'],
        ];

        $nextPopCode = str_pad((string) ((Pop::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);

        $distRow = Setting::where('key', 'config_list_district')->first();$districts = $distRow &&$distRow->value ? (json_decode($distRow->value, true) ?: []) : [ ['name' => 'DHAKA'], ['name' => 'GAZIPUR'], ['name' => 'NARAYANGANJ'], ];$upzRow = Setting::where('key', 'config_list_upazila')->first();
        $upazilas =$upzRow && $upzRow->value ? (json_decode($upzRow->value, true) ?: []) : [
            ['name' => 'Mirpur', 'code' => 'DHAKA'], ['name' => 'Uttara', 'code' => 'DHAKA'], ['name' => 'Savar', 'code' => 'DHAKA'],
        ];

        $tariffRow = Setting::where('key', 'pop_tariffs_list')->first();
        $tariffs =$tariffRow && $tariffRow->value ? (json_decode($tariffRow->value, true) ?: []) : [
            [
                'id' => 1,
                'name' => 'CHAHAT',
                'assigned_pops' => $allPops->first()?->name ?? 'CHAHAT NETWORK',
                'packages_summary' => 'Starter P1 (500), Silver P2 (600), Copper P3 (700), Gold P4 (800), Dimond P5 (1000), Mega P6 (1200), Ultra P7 (1500), EXTREME P7 (2000), Reference/Free',
                'server_name' => $servers->first()?->name ?? 'RE',
                'profiles_summary' => 'Chahat-500tk, Chahat-600tk, Chahat-700tk, Chahat-800tk, Chahat-1000tk, Chahat-1200tk, Chahat-1500tk, Chahat-2000tk, FREE',
                'created_on' => now()->format('d M Y'),
                'created_by' => auth()->user()?->name ?? 'admin',
                'tariff_type' => 'Custom',
                'items' => [
                    ['package' => 'Starter P1 (500)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-500tk', 'rate' => 200, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Silver P2 (600)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-600tk', 'rate' => 240, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Copper P3 (700)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-700tk', 'rate' => 280, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Gold P4 (800)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-800tk', 'rate' => 320, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Dimond P5 (1000)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-1000tk', 'rate' => 400, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Mega P6 (1200)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-1200tk', 'rate' => 480, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Ultra P7 (1500)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-1500tk', 'rate' => 600, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'EXTREME P7 (2000)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-2000tk', 'rate' => 800, 'validity' => 30, 'min_days' => 1],
                    ['package' => 'Reference/Free', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'FREE', 'rate' => 0, 'validity' => 30, 'min_days' => 0],
                ],
            ],
        ];

        $fundRow = Setting::where('key', 'pop_funding_history')->first();
        $fundHistory =$fundRow && $fundRow->value ? (json_decode($fundRow->value, true) ?: []) : [];

        $noticeRow = Setting::where('key', 'pop_notices_list')->first();
        $popNotices = $noticeRow && $noticeRow->value ? (json_decode($noticeRow->value, true) ?: []) : [
            [
                'target' => 'All POPs',
                'title' => 'Monthly Bandwidth & Wallet Settlement Reminder',
                'message' => 'All POP operators are requested to maintain minimum wallet balance before the 10th of each month.',
                'date' => now()->format('d M Y'),
            ],
        ];

        $pgwPayments = Payment::with(['client.pop', 'invoice'])
            ->latest('payment_date')
            ->take(30)
            ->get();

        $popStats = [
            'total_pops' => Pop::count(),
            'total_pop_clients' => Client::whereNotNull('pop_id')->count(),
            'online_pop_clients' => Client::whereNotNull('pop_id')->where('status', 'active')->count(),
        ];

        return view('pops.index', compact(
            'pops',
            'allPops',
            'packages',
            'popPackages',
            'servers',
            'districts',
            'upazilas',
            'nextPopCode',
            'tariffs',
            'fundHistory',
            'popNotices',
            'pgwPayments',
            'popStats',
            'activeTab'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        // 1. Add or Edit POP Package (Independent from Configuration -> Package)
        if ($request->input('pop_action') === 'save_pop_package') {$row = Setting::where('key', 'pop_custom_packages')->first();
            $list =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];

            if (empty($list) &&$request->has('seed_pop_packages')) {
                $list = json_decode((string)$request->input('seed_pop_packages'), true) ?: [];
            }

            $pkgItem = [
                'name' => trim((string) $request->input('pop_pkg_name')),
                'bandwidth_mb' => (int) $request->input('pop_pkg_bw', 5), 'details' => trim((string)$request->input('pop_pkg_details', '')),
            ];

            $editIdx =$request->input('edit_pkg_index');
            if ($editIdx !== null && $editIdx !== '' && isset($list[(int) $editIdx])) {$list[(int) $editIdx] =$pkgItem;
            } else {
                array_unshift($list,$pkgItem);
            }

            Setting::updateOrCreate(['key' => 'pop_custom_packages'], ['group' => 'pop', 'value' => json_encode(array_values($list))]);

            return redirect()->route('pops.index', ['tab' => 'pop-package'])->with('success', 'POP Package saved successfully.');
        }

        // 2. Delete POP Package
        if ($request->input('pop_action') === 'delete_pop_package') {$row = Setting::where('key', 'pop_custom_packages')->first();
            $list =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];

            if (empty($list) &&$request->has('seed_pop_packages')) {
                $list = json_decode((string)$request->input('seed_pop_packages'), true) ?: [];
            }

            $delIdx = (int)$request->input('delete_pkg_index');
            if (isset($list[$delIdx])) {
                array_splice($list,$delIdx, 1);
                Setting::updateOrCreate(['key' => 'pop_custom_packages'], ['group' => 'pop', 'value' => json_encode(array_values($list))]);
            }

            return redirect()->route('pops.index', ['tab' => 'pop-package'])->with('success', 'POP Package deleted.');
        }

        // 3. Handle Tariff Save / Delete
        if ($request->input('pop_action') === 'save_tariff') {$row = Setting::where('key', 'pop_tariffs_list')->first();
            $tariffs =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];

            $tName = strtoupper(trim((string)$request->input('tariff_name', 'NEW TARIFF')));
            $serverName =$request->input('server_name', 'RE');
            $pkgNames =$request->input('pkg_names', []);
            $pkgRates =$request->input('pkg_rates', []);
            $pkgValidities =$request->input('pkg_validities', []);
            $pkgMinDays =$request->input('pkg_min_days', []);

            $items = [];
            $pkgSummary = [];$profSummary = [];
            foreach ($pkgNames as $idx =>$pName) {
                if (! $pName) { continue; }$rate = (float) ($pkgRates[$idx] ?? 0);
                $prof = strtolower($tName).'-'.(int) $rate.'tk';$items[] = [
                    'package' => $pName,
                    'server' => $serverName,
                    'protocol' => 'PPPOE',
                    'profile' => $prof,
                    'rate' => $rate,
                    'validity' => (int) ($pkgValidities[$idx] ?? 30),
                    'min_days' => (int) ($pkgMinDays[$idx] ?? 1),
                ];
                $pkgSummary[] =$pName;
                $profSummary[] =$prof;
            }

            if (empty($items)) {
                $items[] = ['package' => 'Starter P1 (500)', 'server' =>$serverName, 'protocol' => 'PPPOE', 'profile' => strtolower($tName).'-200tk', 'rate' => 200, 'validity' => 30, 'min_days' => 1];$pkgSummary[] = 'Starter P1 (500)';
                $profSummary[] = strtolower($tName).'-200tk';
            }

            $tariffs[] = [
                'id' => count($tariffs) + 1, 'name' =>$tName,
                'assigned_pops' => $request->input('assigned_pop', 'ALL POPS'),
                'packages_summary' => implode(', ', $pkgSummary),
                'server_name' => $serverName,
                'profiles_summary' => implode(', ', $profSummary),
                'created_
