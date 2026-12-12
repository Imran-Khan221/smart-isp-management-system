@extends('layouts.app')

@section('title', 'System Settings - Smart ISP')

@section('content')
<x-breadcrumbs :items="['System' => null, 'Configuration' => null]" />

<div class="saas-card" style="max-width: 780px;">
    <div class="saas-card-header"><h5 class="fw-bold mb-0"><i class="bi bi-gear me-2 text-primary"></i>System Configuration</h5></div>
    <form action="{{ route('system.settings.update') }}" method="POST" class="p-4">
        @csrf @method('PUT')
        @foreach($settings as $group => $items)
            <h6 class="fw-bold text-uppercase text-muted small border-bottom pb-1 mb-3">{{ ucfirst($group) }} Settings</h6>
            <div class="row g-3 mb-4 small">
                @foreach($items as $setting)
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">{{ ucwords(str_replace('_', ' ', $setting->key)) }}</label>
                        @if($setting->key === 'mikrotik_default_mode')
                            <select name="settings[{{ $setting->key }}]" class="form-select">
                                <option value="demo" @selected($setting->value === 'demo')>Demo Mode (Simulated)</option>
                                <option value="live" @selected($setting->value === 'live')>Live Mode (RouterOS API)</option>
                            </select>
                        @else
                            <input type="text" name="settings[{{ $setting->key }}]" class="form-control" value="{{ $setting->value }}">
                        @endif
                    </div>
                @endforeach
            </div>
        @endforeach
        <button type="submit" class="btn btn-navy">Save Configuration</button>
    </form>
</div>
@endsection
