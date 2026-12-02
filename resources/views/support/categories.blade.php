@extends('layouts.app')

@section('title', 'Support Categories - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Support' => route('support.index'), 'Categories' => null]" />

<div class="row g-4">
    <div class="col-lg-8">
        <div class="saas-card">
            <div class="saas-card-header"><h6 class="fw-bold mb-0">Support Categories &amp; SLA</h6></div>
            <div class="table-responsive">
                <table class="table table-isp table-hover small mb-0">
                    <thead><tr><th>Name</th><th>SLA</th><th>Tickets</th><th>Status</th><th class="text-end">Toggle</th></tr></thead>
                    <tbody>
                        @foreach($categories as $cat)
                            <tr>
                                <td class="fw-semibold">{{ $cat->name }}<div class="text-muted" style="font-size: 0.74rem;">{{ $cat->description }}</div></td>
                                <td>{{ $cat->sla_hours }} hrs</td>
                                <td>{{ $cat->tickets_count }}</td>
                                <td><x-status-badge :status="$cat->is_active ? 'active' : 'inactive'" /></td>
                                <td class="text-end">
                                    <form action="{{ route('support.categories.toggle', $cat) }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-light btn-sm border">{{ $cat->is_active ? 'Disable' : 'Enable' }}</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="saas-card p-4">
            <h6 class="fw-bold mb-3">Add Support Category</h6>
            <form action="{{ route('support.categories.store') }}" method="POST" class="small">
                @csrf
                <div class="mb-3"><label class="form-label fw-semibold">Category Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">SLA Target (Hours) *</label><input type="number" name="sla_hours" class="form-control" value="12" min="1" required></div>
                <div class="mb-3"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control"></textarea></div>
                <button type="submit" class="btn btn-navy btn-sm w-100">Create Category</button>
            </form>
        </div>
    </div>
</div>
@endsection
