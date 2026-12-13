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
        $activeTab = $request->string('tab')->toString() ?: 'zone';
        $pops = Pop::withCount(['clients', 'servers', 'employees'])->orderBy('code')->paginate(15)->withQueryString();
        $allPops = Pop::withCount(['clients', 'servers'])->orderBy('name')->get();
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

        $nextPopCode = str_pad((string) ((Pop::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);

        $distRow = Setting::where('key', 'config_list_district')->first();
        $districts = $distRow && $distRow->value ? (json_decode($distRow->value, true) ?: []) : [
            ['name' => 'DHAKA'], ['name' => 'GAZIPUR'], ['name' => 'NARAYANGANJ'],
        ];
        $upzRow = Setting::where('key', 'config_list_upazila')->first();
        $upazilas = $upzRow && $upzRow->value ? (json_decode($upzRow->value, true) ?: []) : [
            ['name' => 'Mirpur', 'code' => 'DHAKA'], ['name' => 'Uttara', 'code' => 'DHAKA'], ['name' => 'Savar', 'code' => 'DHAKA'],
        ];

        $tariffRow = Setting::where('key', 'pop_tariffs_list')->first();
        $tariffs = $tariffRow && $tariffRow->value ? (json_decode($tariffRow->value, true) ?: []) : [
            [
                'id' => 1,
                'name' => 'CHAHAT',
                'assigned_pops' => $allPops->first()?->name ?? 'CHAHAT NETWORK',
                'packages_summary' => 'Starter P1 (500), Silver P2 (600), Reference/Free',
                'server_name' => $servers->first()?->name ?? 'RE',
                'profiles_summary' => 'Chahat-500tk, Chahat-600tk, FREE',
                'created_on' => now()->format('d M Y'),
                'created_by' => auth()->user()?->name ?? 'admin',
                'tariff_type' => 'Custom',
                'items' => [
                    ['package' => 'Starter P1 (500)', 'server' => 'RE', 'protocol' => 'PPPOE', 'profile' => 'Chahat-500tk', 'rate' => 200, 'validity' => 30, 'min_days' => 1],
                ],
            ],
        ];

        $fundRow = Setting::where('key', 'pop_funding_history')->first();
        $fundHistory = $fundRow && $fundRow->value ? (json_decode($fundRow->value, true) ?: []) : [];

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
            'popStats',
            'activeTab'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        // A. Configuration -> Zone (Add / Edit / Delete - Completely separate from POP)
        if ($request->input('pop_action') === 'save_cfg_zone') {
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

        // B. Configuration -> Sub Zone (Add / Edit / Delete - Completely separate from POP)
        if ($request->input('pop_action') === 'save_cfg_sub_zone') {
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
            $row = Setting::where('key', 'pop_custom_packages')->first();
            $list = $row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            if (empty($list) && $request->has('seed_pop_packages')) {
                $list = json_decode((string) $request->input('seed_pop_packages'), true) ?: [];
            }
            $pkgItem = [
                'name' => trim((string) $request->input('pop_pkg_name')),
                'bandwidth_mb' => (int) $request->input('pop_pkg_bw', 5),
                'details' => trim((string)$request->input('pop_pkg_details', '')),
            ];
            $editIdx =$request->input('edit_pkg_index');
            if ($editIdx !== null && $editIdx !== '' && isset($list[(int) $editIdx])) {$list[(int) $editIdx] =$pkgItem;
            } else {
                array_unshift($list,$pkgItem);
            }
            Setting::updateOrCreate(['key' => 'pop_custom_packages'], ['group' => 'pop', 'value' => json_encode(array_values($list))]);

            return redirect()->route('pops.index', ['tab' => 'pop-package'])->with('success', 'POP Package saved.');
        }

        if ($request->input('pop_action') === 'delete_pop_package') {$row = Setting::where('key', 'pop_custom_packages')->first();
            $list =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            $delIdx = (int)$request->input('delete_pkg_index');
            if (isset($list[$delIdx])) {
                array_splice($list,$delIdx, 1);
                Setting::updateOrCreate(['key' => 'pop_custom_packages'], ['group' => 'pop', 'value' => json_encode(array_values($list))]);
            }

            return redirect()->route('pops.index', ['tab' => 'pop-package'])->with('success', 'POP Package deleted.');
        }

        // D. POP -> Tariff Config
        if ($request->input('pop_action') === 'save_tariff') {$row = Setting::where('key', 'pop_tariffs_list')->first();
            $tariffs =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            $tName = strtoupper(trim((string)$request->input('tariff_name', 'NEW TARIFF')));
            $serverName =$request->input('server_name', 'RE');
            $pkgNames =$request->input('pkg_names', []);
            $pkgRates =$request->input('pkg_rates', []);

            $items = [];
            $pkgSummary = [];$profSummary = [];
            foreach ($pkgNames as $idx =>$pName) {
                if (! $pName) {
                    continue;
                }$rate = (float) ($pkgRates[$idx] ?? 0);
                $prof = strtolower($tName).'-'.(int) $rate.'tk';$items[] = ['package' => $pName, 'server' =>$serverName, 'protocol' => 'PPPOE', 'profile' => $prof, 'rate' =>$rate, 'validity' => 30, 'min_days' => 1];
                $pkgSummary[] =$pName;
                $profSummary[] =$prof;
            }

            $tariffs[] = [
                'id' => count($tariffs) + 1,
                'name' =>$tName,
                'assigned_pops' => 'ALL POPS',
                'packages_summary' => implode(', ', $pkgSummary),
                'server_name' => $serverName,
                'profiles_summary' => implode(', ', $profSummary),
                'created_on' => now()->format('d M Y'),
                'created_by' => $request->user()?->name ?? 'admin',
                'tariff_type' => $request->input('tariff_type', 'Custom'),
                'items' => $items,
            ];
            Setting::updateOrCreate(['key' => 'pop_tariffs_list'], ['group' => 'pop', 'value' => json_encode($tariffs)]);

            return redirect()->route('pops.index', ['tab' => 'tariff-config'])->with('success', "Tariff '{$tName}' saved.");
        }

        if ($request->input('pop_action') === 'delete_tariff') {$row = Setting::where('key', 'pop_tariffs_list')->first();
            $tariffs =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            $delIdx = (int)$request->input('tariff_index');
            if (isset($tariffs[$delIdx])) {
                array_splice($tariffs,$delIdx, 1);
                Setting::updateOrCreate(['key' => 'pop_tariffs_list'], ['group' => 'pop', 'value' => json_encode(array_values($tariffs))]);
            }

            return redirect()->route('pops.index', ['tab' => 'tariff-config'])->with('success', 'Tariff deleted.');
        }

        // E. POP -> Funding & Notice
        if ($request->input('pop_action') === 'give_fund') {$row = Setting::where('key', 'pop_funding_history')->first();
            $funds =$row && $row->value ? (json_decode($row->value, true) ?: []) : [];
            $popObj = Pop::find($request->input('pop_id'));
            $amount = (float)$request->input('fund_amount', 0);
            array_unshift($funds, [
                'reseller_name' => $popObj?->name ?? 'POP Branch',
                'invoice_no' => '24t'.now()->format('ymdHis'),
                'fund_amount' => $amount,
                'payment' => $amount,
                'funding_date' => now()->format('d/m/Y'),
                'given_by' => $request->user()?->username ?? 'admin',
                'received_by' => $request->input('payment_by', 'Cash'),
            ]);
            Setting::updateOrCreate(['key' => 'pop_funding_history'], ['group' => 'pop', 'value' => json_encode($funds)]);

            return redirect()->route('pops.index', ['tab' => 'pop-funding'])->with('success', 'Fund credited.');
        }

        if ($request->input('pop_action') === 'save_notice') {$row = Setting::where('key', 'pop_notices_list')->first();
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

        // F. POP -> Add POP (Only creates actual POP branch)
        $code = trim((string)$request->input('code')) ?: str_pad((string) ((Pop::max('id') ?? 0) + 1), 4, '0', STR_PAD_LEFT);
        $name = trim((string) ($request->input('name') ?: 'POP-'.$code));$area = trim((string) ($request->input('area') ?:$request->input('upazila') ?: 'Dhaka'));

        $pop = Pop::create([
            'code' => $code,
            'name' => $name,
            'area' => $area,
            'address' => $request->input('address'),
            'contact_person' => $request->input('contact_person'),
            'phone' => $request->input('phone'),
            'upstream_provider' => $request->input('upstream_provider', 'Main ISP Core'),
            'capacity_gbps' => (float) ($request->input('capacity_gbps') ?: 10),
            'status' =>$request->input('status', 'active'),
            'notes' => json_encode(['pop_type' => $request->input('pop_type', 'Prepaid'), 'tariff_name' =>$request->input('tariff_name', 'CHAHAT')]),
        ]);

        ActivityLogger::log('pop.created', "Created POP {$pop->code} ({$pop->name})", $pop);

        return redirect()->route('pops.index', ['tab' => 'pop-list'])->with('success', "POP {$pop->name} created.");
    }

    public function update(Request $request, Pop$pop): RedirectResponse
    {
        $data =$request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('pops', 'code')->ignore($pop->id)],
            'name' => ['required', 'string', 'max:120'],
            'area' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
        ]);
        $pop->update($data);

        return back()->with('success', "POP {$pop->name} updated.");
    }

    public function destroy(Pop $pop): RedirectResponse
    {
        if ($pop->clients()->exists() or $pop->servers()->exists()) {
            return back()->with('error', 'Cannot delete a POP with assigned clients or routers.');
        }$pop->delete();

        return back()->with('success', 'POP deleted.');
    }

    public function networkDiagram(): View
    {
        $pops = Pop::with(['servers' => fn ($q) =>$q->withCount('clients')])->withCount('clients')->orderBy('code')->get();

        return view('pops.diagram', compact('pops'));
    }
}
