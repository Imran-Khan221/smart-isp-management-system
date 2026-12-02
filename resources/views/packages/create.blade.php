@extends('layouts.app')

@section('title', 'Add Internet Package - Smart ISP')

@section('content')
<x-breadcrumbs :items="['Packages' => route('packages.index'), 'Add Package' => null]" />

<div class="saas-card" style="max-width: 780px;">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0"><i class="bi bi-box-seam text-primary me-2"></i>Create Internet Package</h5>
    </div>
    <form action="{{ route('packages.store') }}" method="POST" class="p-4">
        @csrf
        <div class="row g-3 small">
            <div class="col-md-4"><label class="form-label fw-semibold">Package Code *</label><input type="text" name="code" class="form-control" value="{{ old('code') }}" placeholder="PKG-50M" required></div>
            <div class="col-md-8"><label class="form-label fw-semibold">Package Name *</label><input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="Ultra Fiber 50 Mbps" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Download Speed (Mbps) *</label><input type="number" name="download_speed_mbps" class="form-control" value="{{ old('download_speed_mbps', 25) }}" min="1" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Upload Speed (Mbps) *</label><input type="number" name="upload_speed_mbps" class="form-control" value="{{ old('upload_speed_mbps', 25) }}" min="1" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Validity (Days) *</label><input type="number" name="validity_days" class="form-control" value="{{ old('validity_days', 30) }}" min="1" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Monthly Price (৳) *</label><input type="number" step="0.01" name="monthly_price" class="form-control" value="{{ old('monthly_price', 1000) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Installation Fee (৳)</label><input type="number" step="0.01" name="installation_fee" class="form-control" value="{{ old('installation_fee', 500) }}"></div>
            <div class="col-md-4"><label class="form-label fw-semibold">MikroTik Profile Name</label><input type="text" name="mikrotik_profile" class="form-control" value="{{ old('mikrotik_profile') }}" placeholder="50M-Profile"></div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>
            <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control">{{ old('description') }}</textarea></div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy">Save Package</button>
            <a href="{{ route('packages.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
