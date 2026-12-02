@props(['status'])

@php
    $normalized = strtolower((string) $status);
    $map = [
        'active' => ['badge-soft-success', 'Active'],
        'connected' => ['badge-soft-success', 'Connected'],
        'paid' => ['badge-soft-success', 'Paid'],
        'approved' => ['badge-soft-success', 'Approved'],
        'completed' => ['badge-soft-success', 'Completed'],
        'resolved' => ['badge-soft-success', 'Resolved'],
        'success' => ['badge-soft-success', 'Success'],
        'demo' => ['badge-soft-info', 'Demo Mode'],
        'in_progress' => ['badge-soft-info', 'In Progress'],
        'open' => ['badge-soft-info', 'Open'],
        'partial' => ['badge-soft-warning', 'Partial'],
        'pending' => ['badge-soft-warning', 'Pending'],
        'maintenance' => ['badge-soft-warning', 'Maintenance'],
        'on_leave' => ['badge-soft-warning', 'On Leave'],
        'unpaid' => ['badge-soft-warning', 'Unpaid'],
        'overdue' => ['badge-soft-danger', 'Overdue'],
        'suspended' => ['badge-soft-danger', 'Suspended'],
        'rejected' => ['badge-soft-danger', 'Rejected'],
        'error' => ['badge-soft-danger', 'Error'],
        'failed' => ['badge-soft-danger', 'Failed'],
        'urgent' => ['badge-soft-danger', 'Urgent'],
        'high' => ['badge-soft-danger', 'High'],
        'inactive' => ['badge-soft-secondary', 'Inactive'],
        'disconnected' => ['badge-soft-secondary', 'Disconnected'],
        'closed' => ['badge-soft-secondary', 'Closed'],
        'left' => ['badge-soft-secondary', 'Left'],
        'void' => ['badge-soft-secondary', 'Void'],
        'cancelled' => ['badge-soft-secondary', 'Cancelled'],
        'upgraded' => ['badge-soft-purple', 'Upgraded'],
        'downgraded' => ['badge-soft-info', 'Downgraded'],
        'medium' => ['badge-soft-info', 'Medium'],
        'low' => ['badge-soft-secondary', 'Low'],
    ];
    [$cls, $label] = $map[$normalized] ?? ['badge-soft-secondary', ucfirst(str_replace('_', ' ', $normalized))];
@endphp

<span {{ $attributes->merge(['class' => "badge rounded-pill fw-semibold px-2 py-1 {$cls}"]) }} style="font-size: 0.74rem;">
    {{ $label }}
</span>
