@extends('layouts.app')

@section('title', 'New Connection Request - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Clients' => route('clients.index'), 'Connection Requests' => route('requests.index'), 'New Request' => null]" />

<div class="saas-card" style="max-width: 780px;">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0"><i class="bi bi-person-plus text-primary me-2"></i>Submit New Connection Request</h5>
    </div>
    <form action="{{ route('requests.store') }}" method="POST" class="p-4">
        @csrf
        <div class="row g-3 small">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Applicant Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Phone Number <span class="text-danger">*</span></label>
                <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="017XXXXXXXX" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Area / Thana <span class="text-danger">*</span></label>
                <input type="text" name="area" class="form-control" value="{{ old('area') }}" placeholder="e.g. Mirpur, Uttara" required>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Full Installation Address <span class="text-danger">*</span></label>
                <input type="text" name="address" class="form-control" value="{{ old('address') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nearest POP</label>
                <select name="pop_id" class="form-select">
                    <option value="">Any Available POP</option>
                    @foreach($pops as $pop)
                        <option value="{{ $pop->id }}" @selected(old('pop_id') == $pop->id)>{{ $pop->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Requested Package</label>
                <select name="package_id" class="form-select">
                    <option value="">Decide Later</option>
                    @foreach($packages as $pkg)
                        <option value="{{ $pkg->id }}" @selected(old('package_id') == $pkg->id)>{{ $pkg->name }} (৳{{ number_format((float) $pkg->monthly_price, 0) }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Connection Type <span class="text-danger">*</span></label>
                <select name="connection_type" class="form-select" required>
                    @foreach(['PPPoE', 'Static IP', 'Hotspot'] as $ct)
                        <option value="{{ $ct }}" @selected(old('connection_type', 'PPPoE') === $ct)>{{ $ct }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Preferred Installation Date</label>
                <input type="date" name="preferred_date" class="form-control" value="{{ old('preferred_date') }}">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Notes</label>
                <textarea name="notes" rows="3" class="form-control" placeholder="Building floor, fiber access instructions...">{{ old('notes') }}</textarea>
            </div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i>Submit Connection Request</button>
            <a href="{{ route('requests.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
