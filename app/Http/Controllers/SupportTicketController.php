<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\SupportCategory;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function categories(): View
    {
        $categories = SupportCategory::withCount('tickets')->orderBy('name')->get();

        return view('support.categories', compact('categories'));
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:support_categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'sla_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        $data['is_active'] = true;

        $cat = SupportCategory::create($data);
        ActivityLogger::log('support.category_created', "Created support category {$cat->name}", $cat);

        return back()->with('success', "Support category {$cat->name} created.");
    }

    public function toggleCategory(SupportCategory $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        return back()->with('success', "Category {$category->name} status updated.");
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $popId = $isPopUser ? ($user->activePop()?->id ?? 0) : null;

        $query = SupportTicket::with(['client', 'category', 'assignedEmployee']);
        if ($isPopUser) {
            $query->whereHas('client', fn ($cq) => $cq->where('pop_id', $popId));
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('ticket_number', 'like', "%{$search}%")
                    ->orWhere('subject', 'like', "%{$search}%")
                    ->orWhereHas('client', fn ($cq) => $cq->where('name', 'like', "%{$search}%")->orWhere('customer_id', 'like', "%{$search}%"));
            });
        }
        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($priority = $request->string('priority')->toString()) {
            $query->where('priority', $priority);
        }
        if ($categoryId = $request->integer('category_id')) {
            $query->where('category_id', $categoryId);
        }

        // Technicians see all open/assigned or filter by own
        if ($request->boolean('mine') && $request->user()?->employee) {
            $query->where('assigned_to', $request->user()->employee->id);
        }

        $tickets = $query->latest()->paginate(15)->withQueryString();
        $categories = SupportCategory::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::where('status', 'active')
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $popId))
            ->orderBy('name')->get();
        $clients = Client::where('status', '!=', 'left')
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $popId))
            ->orderBy('name')->get();

        return view('support.index', compact('tickets', 'categories', 'employees', 'clients'));
    }

    public function history(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $popId = $isPopUser ? ($user->activePop()?->id ?? 0) : null;

        $tickets = SupportTicket::with(['client', 'category', 'assignedEmployee'])
            ->when($isPopUser, fn ($q) => $q->whereHas('client', fn ($cq) => $cq->where('pop_id', $popId)))
            ->whereIn('status', ['resolved', 'closed'])
            ->latest('updated_at')
            ->paginate(15);

        return view('support.history', compact('tickets'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'category_id' => ['required', 'exists:support_categories,id'],
            'assigned_to' => ['nullable', 'exists:employees,id'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);

        if ($request->user()?->isPopUser()) {
            $client = Client::findOrFail($data['client_id']);
            if ((int) $client->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
                abort(403, 'Unauthorized client for this POP.');
            }
        }

        $num = (SupportTicket::max('id') ?? 0) + 1;
        $prefix = 'TKT-'.now()->format('Y').'-';
        while (SupportTicket::where('ticket_number', $prefix.str_pad((string) $num, 3, '0', STR_PAD_LEFT))->exists()) {
            $num++;
        }

        $ticket = SupportTicket::create([
            'ticket_number' => $prefix.str_pad((string) $num, 3, '0', STR_PAD_LEFT),
            'client_id' => $data['client_id'],
            'category_id' => $data['category_id'],
            'assigned_to' => $data['assigned_to'] ?? null,
            'created_by' => $request->user()->id,
            'subject' => $data['subject'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'status' => 'open',
        ]);

        ActivityLogger::log('ticket.created', "Created support ticket {$ticket->ticket_number}: {$ticket->subject}", $ticket);

        return redirect()->route('support.show', $ticket)->with('success', "Ticket {$ticket->ticket_number} created.");
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        if ($request->user()?->isPopUser() && (int) $ticket->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized ticket access.');
        }
        $ticket->load(['client.package', 'client.pop', 'category', 'assignedEmployee', 'replies.user.role']);
        $employees = Employee::where('status', 'active')
            ->when($request->user()?->isPopUser(), fn ($q) => $q->where('pop_id', $request->user()->activePop()?->id ?? 0))
            ->orderBy('name')->get();

        return view('support.show', compact('ticket', 'employees'));
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        if ($request->user()?->isPopUser() && (int) $ticket->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized ticket access.');
        }
        $data = $request->validate([
            'message' => ['required', 'string', 'max:3000'],
            'status' => ['nullable', Rule::in(['open', 'in_progress', 'pending', 'resolved', 'closed'])],
            'assigned_to' => ['nullable', 'exists:employees,id'],
            'is_internal_note' => ['nullable', 'boolean'],
        ]);

        $newStatus = $data['status'] ?? $ticket->status;
        $updates = ['status' => $newStatus];

        if (array_key_exists('assigned_to', $data)) {
            $updates['assigned_to'] = $data['assigned_to'];
        }
        if ($newStatus === 'resolved' && ! $ticket->resolved_at) {
            $updates['resolved_at'] = now();
        }
        if ($newStatus === 'closed' && ! $ticket->closed_at) {
            $updates['closed_at'] = now();
        }

        $previousStatus = $ticket->status;
        $ticket->update($updates);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $data['message'],
            'is_internal_note' => (bool) ($data['is_internal_note'] ?? false),
            'status_changed_to' => $newStatus !== $previousStatus ? $newStatus : null,
        ]);

        if (! ($data['is_internal_note'] ?? false) && $ticket->client?->user) {
            ActivityLogger::notify(
                $ticket->client->user,
                "Update on Ticket {$ticket->ticket_number}",
                "Staff responded to your ticket ({$ticket->subject}). Status: ".strtoupper(str_replace('_', ' ', $newStatus)),
                'info',
                route('portal.tickets.show', $ticket)
            );
        }

        ActivityLogger::log('ticket.replied', "Replied to ticket {$ticket->ticket_number} (status: {$newStatus})", $ticket);

        return back()->with('success', 'Ticket reply posted and status updated.');
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        if ($request->user()?->isPopUser() && (int) $ticket->client?->pop_id !== (int) ($request->user()->activePop()?->id ?? 0)) {
            abort(403, 'Unauthorized ticket access.');
        }
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'pending', 'resolved', 'closed'])],
            'assigned_to' => ['nullable', 'exists:employees,id'],
        ]);

        $ticket->update([
            'status' => $data['status'],
            'assigned_to' => $data['assigned_to'] ?? $ticket->assigned_to,
            'resolved_at' => $data['status'] === 'resolved' ? ($ticket->resolved_at ?? now()) : $ticket->resolved_at,
            'closed_at' => $data['status'] === 'closed' ? ($ticket->closed_at ?? now()) : $ticket->closed_at,
        ]);

        ActivityLogger::log('ticket.status_updated', "Updated ticket {$ticket->ticket_number} to {$data['status']}", $ticket);

        return back()->with('success', "Ticket {$ticket->ticket_number} updated to ".str_replace('_', ' ', $data['status']).'.');
    }
}
