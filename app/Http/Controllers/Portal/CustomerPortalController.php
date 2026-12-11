<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\SupportCategory;
use App\Models\SupportTicket;
use App\Models\TicketReply;
use App\Services\ActivityLogger;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function dashboard(Request $request): View
    {
        $client = $request->user()->client()->with(['package', 'pop', 'server', 'activeSubscription.package'])->firstOrFail();

        $currentInvoice = $client->invoices()->latest('invoice_date')->first();
        $totalDue = (float) $client->invoices()->whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount');
        $lastPayment = $client->payments()->latest('payment_date')->first();
        $recentPayments = $client->payments()->with('invoice')->latest('payment_date')->take(5)->get();
        $recentTickets = $client->tickets()->with('category')->latest()->take(5)->get();

        return view('portal.dashboard', compact(
            'client',
            'currentInvoice',
            'totalDue',
            'lastPayment',
            'recentPayments',
            'recentTickets'
        ));
    }

    public function profile(Request $request): View
    {
        $client = $request->user()->client()->with(['package', 'pop', 'server', 'subscriptions.package'])->firstOrFail();

        return view('portal.profile', compact('client'));
    }

    public function package(Request $request): View
    {
        $client = $request->user()->client()->with(['package', 'activeSubscription.package', 'subscriptions.package'])->firstOrFail();

        return view('portal.package', compact('client'));
    }

    public function invoices(Request $request): View
    {
        $client = $request->user()->client;
        $invoices = $client->invoices()->with('items')->latest('invoice_date')->paginate(12);

        return view('portal.invoices', compact('client', 'invoices'));
    }

    public function showInvoice(Request $request, Invoice $invoice): View
    {
        $client = $request->user()->client;
        if ($invoice->client_id !== $client->id) {
            abort(403, 'You are not authorized to view another customer\'s invoice.');
        }

        $invoice->load(['client.package', 'items', 'payments.receiver']);
        $company = $this->companySettings();

        return view('portal.invoice-show', compact('client', 'invoice', 'company'));
    }

    public function downloadInvoicePdf(Request $request, Invoice $invoice): Response
    {
        $client = $request->user()->client;
        if ($invoice->client_id !== $client->id) {
            abort(403, 'You are not authorized to download another customer\'s invoice.');
        }

        $invoice->load(['client.package', 'client.pop', 'items', 'payments.receiver']);
        $company = $this->companySettings();
        $pdf = Pdf::loadView('billing.pdf', compact('invoice', 'company'));

        return $pdf->download($invoice->invoice_number.'.pdf');
    }

    public function payments(Request $request): View
    {
        $client = $request->user()->client;
        $payments = $client->payments()->with('invoice')->latest('payment_date')->paginate(12);

        return view('portal.payments', compact('client', 'payments'));
    }

    public function receipt(Request $request, Payment $payment): View
    {
        $client = $request->user()->client;
        if ($payment->client_id !== $client->id) {
            abort(403, 'You are not authorized to view another customer\'s payment receipt.');
        }

        $payment->load(['client.package', 'invoice', 'receiver']);
        $company = $this->companySettings();

        return view('billing.receipt', compact('payment', 'company'));
    }

    public function tickets(Request $request): View
    {
        $client = $request->user()->client;
        $tickets = $client->tickets()->with(['category', 'assignedEmployee'])->latest()->paginate(12);
        $categories = SupportCategory::where('is_active', true)->orderBy('name')->get();

        return view('portal.tickets', compact('client', 'tickets', 'categories'));
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $client = $request->user()->client;
        $data = $request->validate([
            'category_id' => ['required', 'exists:support_categories,id'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'urgent'])],
        ]);

        $num = (SupportTicket::max('id') ?? 0) + 1;
        $prefix = 'TKT-'.now()->format('Y').'-';
        while (SupportTicket::where('ticket_number', $prefix.str_pad((string) $num, 3, '0', STR_PAD_LEFT))->exists()) {
            $num++;
        }

        $ticket = SupportTicket::create([
            'ticket_number' => $prefix.str_pad((string) $num, 3, '0', STR_PAD_LEFT),
            'client_id' => $client->id,
            'category_id' => $data['category_id'],
            'created_by' => $request->user()->id,
            'subject' => $data['subject'],
            'description' => $data['description'],
            'priority' => $data['priority'],
            'status' => 'open',
        ]);

        ActivityLogger::log('portal.ticket_created', "Customer {$client->customer_id} opened ticket {$ticket->ticket_number}", $ticket);

        return redirect()->route('portal.tickets.show', $ticket)->with('success', "Support ticket {$ticket->ticket_number} submitted.");
    }

    public function showTicket(Request $request, SupportTicket $ticket): View
    {
        $client = $request->user()->client;
        if ($ticket->client_id !== $client->id) {
            abort(403, 'You are not authorized to view another customer\'s ticket.');
        }

        $ticket->load([
            'category',
            'assignedEmployee',
            'replies' => fn ($q) => $q->where('is_internal_note', false)->with('user.role'),
        ]);

        return view('portal.ticket-show', compact('client', 'ticket'));
    }

    public function replyTicket(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $client = $request->user()->client;
        if ($ticket->client_id !== $client->id) {
            abort(403, 'You are not authorized to reply to another customer\'s ticket.');
        }

        $data = $request->validate(['message' => ['required', 'string', 'max:2000']]);

        TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $data['message'],
            'is_internal_note' => false,
        ]);

        if (in_array($ticket->status, ['resolved', 'pending'], true)) {
            $ticket->update(['status' => 'open']);
        }

        return back()->with('success', 'Your reply has been added to the ticket.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $request->user()->update(['password' => Hash::make($request->password)]);
        ActivityLogger::log('portal.password_changed', 'Customer changed portal password', $request->user());

        return back()->with('success', 'Password updated successfully.');
    }

    protected function companySettings(): array
    {
        return [
            'name' => Setting::getValue('company_name', 'Smart ISP Bangladesh Ltd.'),
            'tagline' => Setting::getValue('company_tagline', 'Reliable Fiber Broadband'),
            'phone' => Setting::getValue('company_phone', '+880 1700-000100'),
            'email' => Setting::getValue('company_email', 'support@smartisp.local'),
            'address' => Setting::getValue('company_address', 'Dhaka, Bangladesh'),
        ];
    }
}
