public function payments(Request $request): View|StreamedResponse
    {
        // Ensure approved_by & approved_at columns exist on payments table
        if (! \Illuminate\Support\Facades\Schema::hasColumn('payments', 'approved_by')) {
            \Illuminate\Support\Facades\Schema::table('payments', function (\Illuminate\Database\Schema\Blueprint $table) {
                $table->foreignId('approved_by')->nullable()->after('received_by');
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            });
        }

        // Auto-generate current month package bills so + Receive Bill shows accurate dues
        if (Client::where('status', 'active')->where('is_waiver', false)->exists()) {
            try {
                $this->billingService->generateMonthlyInvoices(now()->format('Y-m'), null, $request->user());
            } catch (Throwable) {
                // Ignore if already generated
            }
        }

        $query = Payment::with(['client.user', 'client.package', 'invoice', 'receiver', 'approver']);

        if ($clientId = $request->string('client_id')->toString()) {
            $query->where('client_id', $clientId);
        }

        if ($fromDate = $request->string('from_date')->toString()) {
            $query->whereDate('payment_date', '>=', $fromDate);
        }

        if ($toDate = $request->string('to_date')->toString()) {
            $query->whereDate('payment_date', '<=', $toDate);
        }

        if ($receivedBy = $request->string('received_by')->toString()) {
            $query->where('received_by', $receivedBy);
        }

        if ($approvedBy = $request->string('approved_by')->toString()) {
            $query->where('approved_by', $approvedBy);
        }

        if ($createdBy = $request->string('created_by')->toString()) {
            $query->where('received_by', $createdBy);
        }

        if ($method = $request->string('payment_method')->toString()) {
            $query->where('payment_method', $method);
        }

        if ($transStatus = $request->string('trans_status')->toString()) {
            if ($transStatus === 'approved') {
                $query->whereNotNull('approved_by');
            } elseif ($transStatus === 'pending') {
                $query->whereNull('approved_by');
            } else {
                $query->whereHas('invoice', fn ($iq) => $iq->where('status', $transStatus));
            }
        }

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                    ->orWhere('transaction_id', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('customer_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->get('export') === 'csv') {
            $rows = (clone $query)->latest('payment_date')->get();
            $filename = 'daily-bill-collection-'.now()->format('Y-m-d').'.csv';

            return response()->streamDownload(function () use ($rows) {
                $handle = fopen('php://output', 'w');
                fputcsv($handle, ['Date', 'C.Code', 'UserName', 'Cus.Name', 'MobileNo', 'Note/Remarks', 'M.Bill', 'Received', 'VAT', 'Discount', 'BalanceDue', 'PaymentMethod', 'ReceivedBy', 'ApprovedBy', 'CreatedBy']);
                foreach ($rows as $pay) {
                    $username = $pay->client?->user?->username ?? $pay->client?->customer_id ?? '-';
                    fputcsv($handle, [
                        $pay->payment_date?->format('d M Y h:i A'),
                        $pay->client?->customer_id,
                        $username,
                        $pay->client?->name,
                        $pay->client?->phone,
                        $pay->notes,
                        $pay->invoice?->total_amount ?? $pay->amount,
                        $pay->amount,
                        $pay->invoice?->tax_amount ?? 0,
                        $pay->invoice?->discount ?? 0,
                        $pay->invoice?->due_amount ?? 0,
                        strtoupper($pay->payment_method),
                        $pay->receiver?->name ?? '-',
                        $pay->approver?->name ?? '',
                        $pay->receiver?->username ?? $pay->receiver?->name ?? '-',
                    ]);
                }
                fclose($handle);
            }, $filename);
        }

        $filteredPayments = (clone $query)->get();
        $totalReceived = (float) $filteredPayments->sum('amount');
        $totalDiscount = (float) $filteredPayments->sum(fn ($p) => (float) ($p->invoice?->discount ?? 0));
        $totalDue = (float) Invoice::whereIn('status', ['unpaid', 'partial', 'overdue'])->sum('due_amount');

        $perPage = in_array((int) $request->get('per_page'), [10, 25, 50, 100]) ? (int) $request->get('per_page') : 25;
        $payments = $query->latest('payment_date')->paginate($perPage)->withQueryString();

        $allClients = Client::with(['user', 'package', 'invoices' => function ($q) {
            $q->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest();
        }])->orderBy('name')->get();

        $staffUsers = User::whereHas('role', fn ($q) => $q->where('name', '!=', 'customer'))->orderBy('name')->get();
        $openInvoices = Invoice::with('client')->whereIn('status', ['unpaid', 'partial', 'overdue'])->latest()->get();

        return view('billing.payments', compact(
            'payments',
            'totalReceived',
            'totalDiscount',
            'totalDue',
            'allClients',
            'staffUsers',
            'openInvoices'
        ));
    }

    public function bulkPaymentAction(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,delete'],
            'payment_ids' => ['required', 'array', 'min:1'],
            'payment_ids.*' => ['integer', 'exists:payments,id'],
        ]);

        $payments = Payment::with('invoice')->whereIn('id', $data['payment_ids'])->get();
        $count = 0;

        if ($data['action'] === 'approve') {
            foreach ($payments as $pay) {
                $pay->update([
                    'approved_by' => $request->user()->id,
                    'approved_at' => now(),
                ]);
                ActivityLogger::log('payment.approved', "Approved receipt #{$pay->receipt_number}", $pay);
                $count++;
            }

            return back()->with('success', "{$count} transaction(s) approved by {$request->user()->name}.");
        }

        foreach ($payments as $pay) {
            if ($pay->invoice) {
                $newPaid = max(0, (float) $pay->invoice->paid_amount - (float) $pay->amount);
                $newDue = max(0, (float) $pay->invoice->total_amount - $newPaid);
                $pay->invoice->update([
                    'paid_amount' => $newPaid,
                    'due_amount' => $newDue,
                    'status' => $newPaid > 0 ? 'partial' : 'unpaid',
                ]);
            }
            ActivityLogger::log('payment.deleted', "Deleted receipt #{$pay->receipt_number}", $pay);
            $pay->delete();
            $count++;
        }

        return back()->with('success', "{$count} transaction(s) deleted and invoice balance restored.");
    }
