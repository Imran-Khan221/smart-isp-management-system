<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BillingService
{
    public function generateInvoiceNumber(string $billingMonth): string
    {
        $prefix = 'INV-'.str_replace('-', '', $billingMonth).'-';
        $count = Invoice::where('invoice_number', 'like', $prefix.'%')->count() + 1;
        while (Invoice::where('invoice_number', $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT))->exists()) {
            $count++;
        }

        return $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    public function generateReceiptNumber(): string
    {
        $prefix = 'RCP-'.now()->format('Ym').'-';
        $count = Payment::where('receipt_number', 'like', $prefix.'%')->count() + 1;
        while (Payment::where('receipt_number', $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT))->exists()) {
            $count++;
        }

        return $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Generate monthly invoices for all active non-waiver subscriptions for a given YYYY-MM month.
     *
     * @return array{created: int, skipped: int}
     */
    public function generateMonthlyInvoices(string $billingMonth, ?int $clientId = null, ?User $actor = null): array
    {
        $periodStart = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $dueDate = $periodStart->copy()->addDays(9); // 10th of the billing month

        $query = Subscription::with(['client', 'package'])
            ->where('status', 'active')
            ->whereHas('client', function ($q) use ($clientId) {
                $q->where('status', 'active')->where('is_waiver', false);
                if ($clientId) {
                    $q->where('id', $clientId);
                }
            });

        $subscriptions = $query->get();
        $created = 0;
        $skipped = 0;

        foreach ($subscriptions as $subscription) {
            $alreadyExists = Invoice::where('subscription_id', $subscription->id)
                ->where('billing_month', $billingMonth)
                ->exists();

            if ($alreadyExists) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($subscription, $billingMonth, $periodStart, $periodEnd, $dueDate, $actor) {
                $subtotal = (float) $subscription->agreed_price;
                $discount = 0.00;
                $total = max($subtotal - $discount, 0);

                $invoice = Invoice::create([
                    'invoice_number' => $this->generateInvoiceNumber($billingMonth),
                    'client_id' => $subscription->client_id,
                    'subscription_id' => $subscription->id,
                    'billing_month' => $billingMonth,
                    'billing_period_start' => $periodStart->toDateString(),
                    'billing_period_end' => $periodEnd->toDateString(),
                    'invoice_date' => now()->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'total_amount' => $total,
                    'paid_amount' => 0,
                    'due_amount' => $total,
                    'status' => $dueDate->isPast() ? 'overdue' : 'unpaid',
                    'generated_by' => $actor?->id,
                ]);

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'item_type' => 'subscription',
                    'description' => ($subscription->package?->name ?? 'Internet Service')." ({$periodStart->format('M Y')})",
                    'quantity' => 1,
                    'unit_price' => $subtotal,
                    'total_price' => $subtotal,
                ]);
            });

            $created++;
        }

        if ($created > 0) {
            ActivityLogger::log(
                'invoice.batch_generated',
                "Generated {$created} monthly invoice(s) for {$billingMonth} ({$skipped} skipped)",
                null,
                ['billing_month' => $billingMonth, 'created' => $created, 'skipped' => $skipped],
                $actor
            );
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    public function createSingleInvoice(Client $client, array $data, ?User $actor = null): Invoice
    {
        return DB::transaction(function () use ($client, $data, $actor) {
            $billingMonth = $data['billing_month'] ?? now()->format('Y-m');
            $periodStart = Carbon::createFromFormat('Y-m', $billingMonth)->startOfMonth();
            $periodEnd = $periodStart->copy()->endOfMonth();
            $subscription = $client->activeSubscription;

            $subtotal = (float) $data['subtotal'];
            $discount = (float) ($data['discount'] ?? 0);
            if ($discount < 0 || $discount > $subtotal) {
                throw new InvalidArgumentException('Discount cannot exceed subtotal or be negative.');
            }
            $total = round($subtotal - $discount, 2);

            $invoice = Invoice::create([
                'invoice_number' => $this->generateInvoiceNumber($billingMonth),
                'client_id' => $client->id,
                'subscription_id' => $subscription?->id,
                'billing_month' => $billingMonth,
                'billing_period_start' => $periodStart->toDateString(),
                'billing_period_end' => $periodEnd->toDateString(),
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'due_date' => $data['due_date'] ?? $periodStart->copy()->addDays(9)->toDateString(),
                'subtotal' => $subtotal,
                'discount' => $discount,
                'total_amount' => $total,
                'paid_amount' => 0,
                'due_amount' => $total,
                'status' => 'unpaid',
                'notes' => $data['notes'] ?? null,
                'generated_by' => $actor?->id,
            ]);

            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'item_type' => $data['item_type'] ?? 'subscription',
                'description' => $data['description'] ?? (($client->package?->name ?? 'Internet Service')." ({$periodStart->format('M Y')})"),
                'quantity' => 1,
                'unit_price' => $subtotal,
                'total_price' => $subtotal,
            ]);

            ActivityLogger::log('invoice.created', "Created invoice {$invoice->invoice_number} for {$client->customer_id} (৳{$total})", $invoice, [], $actor);

            return $invoice;
        });
    }

    public function recordPayment(Invoice $invoice, array $data, User $receiver): Payment
    {
        return DB::transaction(function () use ($invoice, $data, $receiver) {
            /** @var Invoice $lockedInvoice */
            $lockedInvoice = Invoice::whereKey($invoice->id)->lockForUpdate()->firstOrFail();

            if ($lockedInvoice->status === 'void') {
                throw new InvalidArgumentException('Cannot record a payment on a void invoice.');
            }

            if ($lockedInvoice->status === 'paid' || (float) $lockedInvoice->due_amount <= 0) {
                throw new InvalidArgumentException('This invoice is already fully paid.');
            }

            $amount = round((float) $data['amount'], 2);
            $dueAmount = round((float) $lockedInvoice->due_amount, 2);

            if ($amount <= 0) {
                throw new InvalidArgumentException('Payment amount must be greater than zero.');
            }

            if ($amount > $dueAmount) {
                throw new InvalidArgumentException("Payment amount (৳{$amount}) exceeds remaining due (৳{$dueAmount}).");
            }

            $txId = ! empty($data['transaction_id']) ? trim((string) $data['transaction_id']) : null;
            if ($txId && Payment::where('transaction_id', $txId)->exists()) {
                throw new InvalidArgumentException("Duplicate transaction ID detected: {$txId}.");
            }

            $payment = Payment::create([
                'receipt_number' => $this->generateReceiptNumber(),
                'invoice_id' => $lockedInvoice->id,
                'client_id' => $lockedInvoice->client_id,
                'payment_method' => $data['payment_method'],
                'transaction_id' => $txId,
                'amount' => $amount,
                'payment_date' => $data['payment_date'] ?? now(),
                'received_by' => $receiver->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $newPaid = round((float) $lockedInvoice->paid_amount + $amount, 2);
            $newDue = round(max((float) $lockedInvoice->total_amount - $newPaid, 0), 2);
            $newStatus = $newDue <= 0
                ? 'paid'
                : ($newPaid > 0 ? 'partial' : ($lockedInvoice->due_date->isPast() ? 'overdue' : 'unpaid'));

            $lockedInvoice->update([
                'paid_amount' => $newPaid,
                'due_amount' => $newDue,
                'status' => $newStatus,
            ]);

            $pop = $lockedInvoice->client?->pop;
            $split = $pop ? app(TariffService::class)->calculateCommissionSplit($pop, $amount) : null;

            ActivityLogger::log(
                'payment.recorded',
                "Recorded payment {$payment->receipt_number} of ৳{$amount} on {$lockedInvoice->invoice_number} via {$payment->payment_method}",
                $payment,
                array_filter([
                    'invoice_id' => $lockedInvoice->id,
                    'amount' => $amount,
                    'pop_id' => $pop?->id,
                    'commission_percent' => $split['commission_percent'] ?? null,
                    'pop_share' => $split['pop_share'] ?? null,
                    'admin_share' => $split['admin_share'] ?? null,
                ], fn ($v) => $v !== null),
                $receiver
            );

            if ($lockedInvoice->client?->user) {
                ActivityLogger::notify(
                    $lockedInvoice->client->user,
                    'Payment Received',
                    "Payment of ৳{$amount} ({$payment->receipt_number}) recorded for invoice {$lockedInvoice->invoice_number}.",
                    'success',
                    route('portal.invoices.show', $lockedInvoice)
                );
            }

            return $payment;
        });
    }
}
