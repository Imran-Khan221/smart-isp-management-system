<?php

namespace App\Http\Controllers;

use App\Models\Pop;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PopController extends Controller
{
    public function index(): View
    {
        $pops = Pop::withCount(['clients', 'servers', 'employees'])->orderBy('code')->paginate(15);

        return view('pops.index', compact('pops'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:pops,code'],
            'name' => ['required', 'string', 'max:120'],
            'area' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'upstream_provider' => ['nullable', 'string', 'max:120'],
            'capacity_gbps' => ['required', 'numeric', 'min:0.1'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $pop = Pop::create($data);
        ActivityLogger::log('pop.created', "Created POP {$pop->code} ({$pop->name})", $pop);

        return back()->with('success', "POP {$pop->name} created.");
    }

    public function update(Request $request, Pop $pop): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('pops', 'code')->ignore($pop->id)],
            'name' => ['required', 'string', 'max:120'],
            'area' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'upstream_provider' => ['nullable', 'string', 'max:120'],
            'capacity_gbps' => ['required', 'numeric', 'min:0.1'],
            'status' => ['required', Rule::in(['active', 'maintenance', 'inactive'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $pop->update($data);
        ActivityLogger::log('pop.updated', "Updated POP {$pop->code}", $pop);

        return back()->with('success', "POP {$pop->name} updated.");
    }

    public function destroy(Pop $pop): RedirectResponse
    {
        if ($pop->clients()->exists() || $pop->servers()->exists()) {
            return back()->with('error', 'Cannot delete a POP that still has assigned clients or routers.');
        }

        $pop->delete();

        return back()->with('success', 'POP deleted.');
    }

    public function networkDiagram(): View
    {
        $pops = Pop::with(['servers' => fn ($q) => $q->withCount('clients')])
            ->withCount('clients')
            ->orderBy('code')
            ->get();

        return view('pops.diagram', compact('pops'));
    }
}
