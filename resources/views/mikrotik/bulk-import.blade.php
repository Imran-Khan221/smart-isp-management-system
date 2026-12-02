@extends('layouts.app')

@section('title', 'Bulk Client Import - Smart ISP')

@section('content')
<x-breadcrumbs :items="['MikroTik' => route('mikrotik.index'), 'Bulk Clients Import' => null]" />

<div class="saas-card p-4" style="max-width: 820px;">
    <h5 class="fw-bold mb-1"><i class="bi bi-file-earmark-spreadsheet text-primary me-2"></i>Bulk Clients Import (CSV Format)</h5>
    <p class="text-muted small mb-3">Upload a <code>.csv</code> file (max 2 MB) or paste comma-separated client rows using: <code>Name, Phone, Area, PPPoE_Username, Address</code></p>

    <form action="{{ route('mikrotik.bulkImport.execute') }}" method="POST" enctype="multipart/form-data" class="small">
        @csrf
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Default Package *</label>
                <select name="package_id" class="form-select form-select-sm" required>
                    @foreach($packages as $pkg)<option value="{{ $pkg->id }}">{{ $pkg->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Default POP</label>
                <select name="pop_id" class="form-select form-select-sm">
                    <option value="">None</option>
                    @foreach($pops as $pop)<option value="{{ $pop->id }}">{{ $pop->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Default Server</label>
                <select name="server_id" class="form-select form-select-sm">
                    <option value="">None</option>
                    @foreach($servers as $srv)<option value="{{ $srv->id }}">{{ $srv->name }}</option>@endforeach
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Upload CSV File (Optional)</label>
                <input type="file" name="csv_file" accept=".csv,.txt" class="form-control form-control-sm">
                <div class="text-muted mt-1" style="font-size: 0.74rem;">If a file is uploaded, it takes priority over the pasted CSV rows below.</div>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Or Paste CSV Rows</label>
                <textarea name="csv_rows" rows="6" class="form-control font-monospace">{{ old('csv_rows', "Name,Phone,Area,PPPoE,Address\nMehedi Hassan,01712001122,Mirpur,mehedi_101,House 9 Block A Mirpur\nNusrat Tania,01712001123,Uttara,nusrat_102,Road 5 Sector 7 Uttara") }}</textarea>
            </div>
        </div>
        <button type="submit" class="btn btn-navy btn-sm"><i class="bi bi-upload me-1"></i>Run Bulk Import</button>
    </form>
</div>
@endsection
