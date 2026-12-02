@extends('layouts.app')

@section('title', "Edit {$package->name} - Smart ISP")

@section('content')
<x-breadcrumbs :items="['Packages' => route('packages.index'), 'Edit Package' => null]" />

<div class="saas-card" style="max-width: 780px;">
    <div class="saas-card-header">
        <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Package: {{ $package->name }}</h5>
    </div>
    <form action="{{ route('packages.update', $package) }}" method="POST" class="p-4">
        @csrf @method('PUT')
        <div class="row g-3 small">
            <div class="col-md-4"><label class="form-label fw-semibold">Code</label><input type="text" name="code" class="form-control" value="{{ old('code', $package->code) }}" required></div>
            <div class="col-md-8"><label class="form-label fw-semibold">Name</label><input type="text" name="name" class="form-control" value="{{ old('name', $package->name) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Download (Mbps)</label><input type="number" name="download_speed_mbps" class="form-control" value="{{ old('download_speed_mbps', $package->download_speed_mbps) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Upload (Mbps)</label><input type="number" name="upload_speed_mbps" class="form-control" value="{{ old('upload_speed_mbps', $package->upload_speed_mbps) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Validity (Days)</label><input type="number" name="validity_days" class="form-control" value="{{ old('validity_days', $package->validity_days) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Monthly Price (৳)</label><input type="number" step="0.01" name="monthly_price" class="form-control" value="{{ old('monthly_price', $package->monthly_price) }}" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Installation Fee (৳)</label><input type="number" step="0.01" name="installation_fee" class="form-control" value="{{ old('installation_fee', $package->installation_fee) }}"></div>
            <div class="col-md-4"><label class="form-label fw-semibold">MikroTik Profile</label><input type="text" name="mikrotik_profile" class="form-control" value="{{ old('mikrotik_profile', $package->mikrotik_profile) }}"></div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Status</label>
                <select name="status" class="form-select">
                    <option value="active" @selected($package->status === 'active')>Active</option>
                    <option value="inactive" @selected($package->status === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-12"><label class="form-label fw-semibold">Description</label><textarea name="description" rows="2" class="form-control">{{ old('description', $package->description) }}</textarea></div>
        </div>
        <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-navy">Update Package</button>
            <a href="{{ route('packages.index') }}" class="btn btn-light border">Cancel</a>
        </div>
    </form>
</div>
@endsection
