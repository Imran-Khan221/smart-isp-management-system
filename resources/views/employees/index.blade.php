@extends('layouts.app')

@section('title', 'HR & Payroll - Smart ISP')

@push('styles')
<style>
    .hr-tab-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 16px;
    }
    .hr-tab-pill {
        background-color: #f1f5f9;
        color: #16324f;
        border: 1px solid #cbd5e1;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 12px;
        font-weight: 600;
        text-decoration: none;
        transition: all 0.15s;
    }
    .hr-tab-pill:hover {
        background-color: #e2e8f0;
        color: #0f172a;
    }
    .hr-tab-pill.active {
        background-color: #16324f;
        color: #ffffff;
        border-color: #16324f;
    }
    .table-hr thead th {
        background-color: #16324f !important;
        color: #ffffff !important;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        padding: 10px 8px;
    }
    .table-hr tbody td {
        font-size: 12.5px;
        vertical-align: middle;
        padding: 9px 8px;
    }
</style>
@endpush

@section('content')
@php
    $titles = [
        'department' => ['Department Management', 'Manage company departments and staff allocation'],
        'payhead' => ['Payhead Configuration', 'Manage salary allowances, bonuses, and deductions'],
        'payroll' => ['Payroll Processing', 'Generate and process monthly employee payroll'],
        'position' => ['Designation & Position', 'Manage job roles and organizational hierarchy'],
        'payslip' => ['Employee Payslips', 'View and print monthly salary payslips'],
        'add' => ['Add New Employee', 'Register employee profile (assign login credentials later from App Users)'],
        'list' => ['Employee List', 'All registered ISP staff members'],
        'salary-sheet' => ['Monthly Salary Sheet', 'Complete salary disbursement summary sheet'],
        'resign-rule' => ['Resignation Rules & Policy', 'Notice period and clearance rules'],
        'resignation' => ['Employee Resignation', 'Process staff resignation and exit status'],
        'rejoin' => ['Employee Rejoin', 'Reinstate former or inactive staff members'],
    ];
    $pageInfo = $titles[$activeTab] ?? $titles['list'];
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="fw-bold mb-0"><i class="bi bi-person-vcard-fill text-primary me-2"></i>{{ $pageInfo[0] }}</h4>
        <div class="text-muted small">{{ $pageInfo[1] }}</div>
    </div>
    <x-breadcrumbs :items="['HR & Payroll' => route('employees.index'), $pageInfo[0] => null]" />
</div>

{{-- Quick Navigation Pills matching Sidebar --}}
<div class="hr-tab-bar">
    <a href="{{ route('employees.index', ['tab' => 'department']) }}" class="hr-tab-pill {{ $activeTab === 'department' ? 'active' : '' }}">Department</a>
    <a href="{{ route('employees.index', ['tab' => 'payhead']) }}" class="hr-tab-pill {{ $activeTab === 'payhead' ? 'active' : '' }}">Payhead</a>
    <a href="{{ route('employees.index', ['tab' => 'payroll']) }}" class="hr-tab-pill {{ $activeTab === 'payroll' ? 'active' : '' }}">Payroll</a>
    <a href="{{ route('employees.index', ['tab' => 'position']) }}" class="hr-tab-pill {{ $activeTab === 'position' ? 'active' : '' }}">Position</a>
    <a href="{{ route('employees.index', ['tab' => 'payslip']) }}" class="hr-tab-pill {{ $activeTab === 'payslip' ? 'active' : '' }}">Payslip</a>
    <a href="{{ route('employees.index', ['tab' => 'add']) }}" class="hr-tab-pill {{ $activeTab === 'add' ? 'active' : '' }}">Add Employee</a>
    <a href="{{ route('employees.index') }}" class="hr-tab-pill {{ $activeTab === 'list' ? 'active' : '' }}">Employee List</a>
    <a href="{{ route('employees.index', ['tab' => 'salary-sheet']) }}" class="hr-tab-pill {{ $activeTab === 'salary-sheet' ? 'active' : '' }}">Salary Sheet</a>
    <a href="{{ route('employees.leaves', ['tab' => 'resign-rule']) }}" class="hr-tab-pill {{ $activeTab === 'resign-rule' ? 'active' : '' }}">Resign Rule</a>
    <a href="{{ route('employees.leaves', ['tab' => 'resignation']) }}" class="hr-tab-pill {{ $activeTab === 'resignation' ? 'active' : '' }}">Resignation</a>
    <a href="{{ route('employees.leaves', ['tab' => 'rejoin']) }}" class="hr-tab-pill {{ $activeTab === 'rejoin' ? 'active' : '' }}">Rejoin</a>
    <a href="{{ route('employees.leaves') }}" class="hr-tab-pill">Attendance</a>
</div>

{{-- 1. DEPARTMENT TAB --}}
@if($activeTab === 'department')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Active Departments</h6>
            <a href="{{ route('employees.index', ['tab' => 'add']) }}" class="btn btn-navy btn-sm">+ Add Staff to Department</a>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-hr mb-0">
                <thead>
                    <tr>
                        <th>Serial</th>
                        <th>Department Name</th>
                        <th>Total Employees</th>
                        <th>Monthly Salary Budget (৳)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $i => $dept)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-bold">{{ $dept->department }}</td>
                            <td>{{ $dept->total_staff }}</td>
                            <td class="fw-semibold text-success">৳{{ number_format((float) $dept->total_salary, 2) }}</td>
                            <td><span class="badge bg-success">Active</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-4 text-muted">No departments found. Add an employee to create a department.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 2. PAYHEAD TAB --}}
@elseif($activeTab === 'payhead')
    <div class="saas-card p-3">
        <h6 class="fw-bold mb-3">Salary Payhead Components</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-hr mb-0">
                <thead>
                    <tr>
                        <th>Serial</th>
                        <th>Payhead Name</th>
                        <th>Type</th>
                        <th>Calculation</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>1</td><td class="fw-bold">Basic Salary</td><td><span class="badge bg-success">Addition</span></td><td>60% of Gross Salary</td><td><span class="badge bg-primary">Active</span></td></tr>
                    <tr><td>2</td><td class="fw-bold">House Rent Allowance (HRA)</td><td><span class="badge bg-success">Addition</span></td><td>25% of Gross Salary</td><td><span class="badge bg-primary">Active</span></td></tr>
                    <tr><td>3</td><td class="fw-bold">Medical &amp; Conveyance</td><td><span class="badge bg-success">Addition</span></td><td>15% of Gross Salary</td><td><span class="badge bg-primary">Active</span></td></tr>
                    <tr><td>4</td><td class="fw-bold">Field Overtime / Mobile Bill</td><td><span class="badge bg-info text-dark">Allowance</span></td><td>Fixed / Variable</td><td><span class="badge bg-primary">Active</span></td></tr>
                    <tr><td>5</td><td class="fw-bold">Late / Unpaid Leave Deduction</td><td><span class="badge bg-danger">Deduction</span></td><td>Per Day Pro-rata</td><td><span class="badge bg-primary">Active</span></td></tr>
                </tbody>
            </table>
        </div>
    </div>

{{-- 3. PAYROLL & 8. SALARY SHEET TABS --}}
@elseif($activeTab === 'payroll' || $activeTab === 'salary-sheet')
    <div class="saas-card p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h6 class="fw-bold mb-0">{{ $activeTab === 'payroll' ? 'Monthly Payroll Generation' : 'Salary Sheet' }} ({{ now()->format('F Y') }})</h6>
            <button type="button" onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print Salary Sheet</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-hr mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Employee Name</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Basic (60%)</th>
                        <th>Allowances (40%)</th>
                        <th>Deduction</th>
                        <th>Net Payable (৳)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php $totalNet = 0; @endphp
                    @forelse($allEmployees->where('status', 'active') as $emp)
                        @php
                            $gross = (float) $emp->salary;
                            $basic = $gross * 0.60;
                            $allow = $gross * 0.40;
                            $totalNet += $gross;
                        @endphp
                        <tr>
                            <td class="fw-bold">{{ $emp->employee_code }}</td>
                            <td class="fw-semibold">{{ $emp->name }}</td>
                            <td>{{ $emp->department }}</td>
                            <td>{{ $emp->designation }}</td>
                            <td>৳{{ number_format($basic, 2) }}</td>
                            <td>৳{{ number_format($allow, 2) }}</td>
                            <td>৳0.00</td>
                            <td class="fw-bold text-success">৳{{ number_format($gross, 2) }}</td>
                            <td>
                                <a href="{{ route('employees.index', ['tab' => 'payslip', 'emp_id' => $emp->id]) }}" class="btn btn-sm btn-outline-primary py-0 px-2">Payslip</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center py-4 text-muted">No active employees found for payroll.</td></tr>
                    @endforelse
                </tbody>
                @if($totalNet > 0)
                    <tfoot>
                        <tr class="fw-bold bg-light">
                            <td colspan="7" class="text-end">TOTAL MONTHLY PAYROLL:</td>
                            <td class="text-success">৳{{ number_format($totalNet, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

{{-- 4. POSITION TAB --}}
@elseif($activeTab === 'position')
    <div class="saas-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h6 class="fw-bold mb-0">Job Positions &amp; Designations</h6>
            <a href="{{ route('employees.index', ['tab' => 'add']) }}" class="btn btn-navy btn-sm">+ Add Employee</a>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-hr mb-0">
                <thead>
                    <tr>
                        <th>Serial</th>
                        <th>Position / Designation</th>
                        <th>Department</th>
                        <th>Assigned Staff</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($positions as $i => $pos)
                        <tr>
                            <td>{{ $i + 1 }}</td>
                            <td class="fw-bold">{{ $pos->designation }}</td>
                            <td>{{ $pos->department }}</td>
                            <td>{{ $pos->total_staff }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center py-4 text-muted">No positions found yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 5. PAYSLIP TAB --}}
@elseif($activeTab === 'payslip')
    @php
        $selectedEmp = request('emp_id') ? $allEmployees->firstWhere('id', (int) request('emp_id')) : $allEmployees->first();
    @endphp
    <div class="saas-card p-4">
        <form method="GET" action="{{ route('employees.index') }}" class="row g-2 mb-4 align-items-end">
            <input type="hidden" name="tab" value="payslip">
            <div class="col-md-5">
                <label class="form-label fw-bold small">SELECT EMPLOYEE FOR PAYSLIP</label>
                <select name="emp_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach($allEmployees as $emp)
                        <option value="{{ $emp->id }}" @selected($selectedEmp?->id === $emp->id)>{{ $emp->employee_code }} - {{ $emp->name }} ({{ $emp->designation }})</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <button type="button" onclick="window.print()" class="btn btn-navy btn-sm"><i class="bi bi-printer me-1"></i>Print Payslip</button>
            </div>
        </form>

        @if($selectedEmp)
            @php $g = (float) $selectedEmp->salary; @endphp
            <div class="border rounded p-4 bg-white">
                <div class="d-flex justify-content-between border-bottom pb-3 mb-3">
                    <div>
                        <h5 class="fw-bold mb-0">SMART ISP MANAGEMENT SYSTEM</h5>
                        <div class="text-muted small">Monthly Salary Payslip &bull; {{ now()->format('F Y') }}</div>
                    </div>
                    <div class="text-end small">
                        <div><strong>Employee ID:</strong> {{ $selectedEmp->employee_code }}</div>
                        <div><strong>Joining Date:</strong> {{ $selectedEmp->joining_date }}</div>
                    </div>
                </div>
                <div class="row mb-3 small">
                    <div class="col-6">
                        <div><strong>Name:</strong> {{ $selectedEmp->name }}</div>
                        <div><strong>Department:</strong> {{ $selectedEmp->department }}</div>
                    </div>
                    <div class="col-6 text-end">
                        <div><strong>Designation:</strong> {{ $selectedEmp->designation }}</div>
                        <div><strong>Phone:</strong> {{ $selectedEmp->phone }}</div>
                    </div>
                </div>
                <table class="table table-bordered small mb-0">
                    <thead class="table-light">
                        <tr><th>Earnings</th><th class="text-end">Amount (৳)</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Basic Salary (60%)</td><td class="text-end">{{ number_format($g * 0.6, 2) }}</td></tr>
                        <tr><td>House Rent Allowance (25%)</td><td class="text-end">{{ number_format($g * 0.25, 2) }}</td></tr>
                        <tr><td>Medical &amp; Transport Allowance (15%)</td><td class="text-end">{{ number_format($g * 0.15, 2) }}</td></tr>
                        <tr class="fw-bold table-success"><td>Net Salary Paid</td><td class="text-end">৳{{ number_format($g, 2) }}</td></tr>
                    </tbody>
                </table>
            </div>
        @else
            <div class="text-muted text-center py-4">No employees available to generate payslip.</div>
        @endif
    </div>

{{-- 6. ADD EMPLOYEE TAB (Screenshot-Matched: Employee Only, 4 Cards) --}}
@elseif($activeTab === 'add')
    <form action="{{ route('employees.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <style>
            .emp-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 6px; margin-bottom: 18px; overflow: hidden; }
            .emp-card-hdr { padding: 12px 18px; border-bottom: 1px solid #f1f5f9; font-weight: 600; font-size: 15px; color: #334155; display: flex; align-items: center; gap: 10px; }
            .emp-card-body { padding: 16px 18px; }
            .emp-lbl { font-size: 10.5px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.3px; margin-bottom: 4px; display: block; }
            .emp-submit-pill { background-color: #16324f; color: #fff; border: none; border-radius: 22px; padding: 8px 26px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 7px; }
            .emp-submit-pill:hover { background-color: #0e243b; color: #fff; }
        </style>

        {{-- Card 1: Basic Information --}}
        <div class="emp-card">
            <div class="emp-card-hdr">
                <i class="bi bi-person-lines-fill text-primary"></i>
                <span>Basic Information</span>
            </div>
            <div class="emp-card-body row g-3 small">
                <div class="col-md-3">
                    <label class="emp-lbl">EMPLOYEE NAME <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">DATE OF BIRTH</label>
                    <input type="date" name="date_of_birth" class="form-control form-control-sm" value="{{ old('date_of_birth') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">GENDER</label>
                    <select name="gender" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach(['Male', 'Female', 'Other'] as $g)
                            <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">PERSONAL CONTACT NO. <span class="text-danger">*</span></label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}" required>
                </div>

                <div class="col-md-3">
                    <label class="emp-lbl">OFFICE CONTACT NO. <span class="text-danger">*</span></label>
                    <input type="text" name="office_phone" class="form-control form-control-sm" value="{{ old('office_phone') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">GURDIAN CONTACT NO.</label>
                    <input type="text" name="guardian_phone" class="form-control form-control-sm" value="{{ old('guardian_phone') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">MARITAL STATUS</label>
                    <select name="marital_status" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach(['Single', 'Married', 'Divorced'] as $ms)
                            <option value="{{ $ms }}" @selected(old('marital_status') === $ms)>{{ $ms }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">NID NUMBER/BIRTH CERTIFICATE</label>
                    <input type="text" name="nid_number" class="form-control form-control-sm" value="{{ old('nid_number') }}">
                </div>

                <div class="col-md-3">
                    <label class="emp-lbl">EMAIL</label>
                    <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">FACEBOOK ID LINK</label>
                    <input type="text" name="facebook_link" class="form-control form-control-sm" value="{{ old('facebook_link') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">REFERENCE</label>
                    <input type="text" name="reference" class="form-control form-control-sm" value="{{ old('reference') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">DISTRICT</label>
                    <select name="district" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach($districts as $dist)
                            <option value="{{ $dist['name'] }}" @selected(old('district') === $dist['name'])>{{ $dist['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="emp-lbl">UPAZILA</label>
                    <select name="upazila" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach($upazilas as $upz)
                            <option value="{{ $upz['name'] }}" @selected(old('upazila') === $upz['name'])>{{ $upz['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-9"></div>

                <div class="col-md-4">
                    <label class="emp-lbl">WORKING EXPERIENCE</label>
                    <textarea name="working_experience" rows="2" class="form-control form-control-sm">{{ old('working_experience') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="emp-lbl">PRESENT ADDRESS</label>
                    <textarea name="present_address" rows="2" class="form-control form-control-sm">{{ old('present_address') }}</textarea>
                </div>
                <div class="col-md-4">
                    <label class="emp-lbl">PERMANENT ADDRESS</label>
                    <textarea name="permanent_address" rows="2" class="form-control form-control-sm">{{ old('permanent_address') }}</textarea>
                </div>
            </div>
        </div>

        {{-- Card 2: Attendance Information --}}
        <div class="emp-card">
            <div class="emp-card-hdr">
                <i class="bi bi-mortarboard-fill text-primary"></i>
                <span>Attendance Information</span>
            </div>
            <div class="emp-card-body row g-3 small">
                <div class="col-md-3">
                    <label class="emp-lbl">DEVICE</label>
                    <select name="attendance_device" class="form-select form-select-sm">
                        <option value="">Select Device</option>
                        @foreach($deviceOptions as $dev)
                            <option value="{{ $dev['name'] }}" @selected(old('attendance_device') === $dev['name'])>{{ $dev['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">PUNCH CARD ID</label>
                    <input type="text" name="punch_card_id" class="form-control form-control-sm" value="{{ old('punch_card_id') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">INTIME <span class="text-danger">*</span></label>
                    <input type="time" name="in_time" class="form-control form-control-sm" value="{{ old('in_time', '09:00') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">OUTTIME <span class="text-danger">*</span></label>
                    <input type="time" name="out_time" class="form-control form-control-sm" value="{{ old('out_time', '18:00') }}" required>
                </div>
            </div>
        </div>

        {{-- Card 3: Educational qualification --}}
        <div class="emp-card">
            <div class="emp-card-hdr">
                <i class="bi bi-mortarboard text-primary"></i>
                <span>Educational qualification</span>
            </div>
            <div class="emp-card-body row g-3 small">
                <div class="col-md-4">
                    <label class="emp-lbl">LAST ACHIEVED DEGREE</label>
                    <input type="text" name="last_degree" class="form-control form-control-sm" value="{{ old('last_degree') }}">
                </div>
                <div class="col-md-4">
                    <label class="emp-lbl">INSTITUTION/BOARD</label>
                    <input type="text" name="institution_board" class="form-control form-control-sm" value="{{ old('institution_board') }}">
                </div>
                <div class="col-md-4">
                    <label class="emp-lbl">PASSING YEAR</label>
                    <input type="text" name="passing_year" class="form-control form-control-sm" value="{{ old('passing_year') }}">
                </div>
            </div>
        </div>

        {{-- Card 4: Posting information --}}
        <div class="emp-card">
            <div class="emp-card-hdr">
                <i class="bi bi-person-circle text-primary"></i>
                <span>Posting information</span>
            </div>
            <div class="emp-card-body row g-3 small">
                <div class="col-md-4">
                    <label class="emp-lbl">JOINING DATE <span class="text-danger">*</span></label>
                    <input type="date" name="joining_date" class="form-control form-control-sm" value="{{ old('joining_date', now()->toDateString()) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="emp-lbl">DEPARTMENT</label>
                    <select name="department" class="form-select form-select-sm">
                        <option value="">Select</option>
                        @foreach($departmentOptions as $dept)
                            <option value="{{ $dept['name'] }}" @selected(old('department') === $dept['name'])>{{ $dept['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="emp-lbl">POSITION / DESIGNATION: <span class="text-danger">*</span></label>
                    <select name="designation" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($designationOptions as $desig)
                            <option value="{{ $desig['name'] }}" @selected(old('designation') === $desig['name'])>{{ $desig['name'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">IMAGE</label>
                    <input type="file" name="image" class="form-control form-control-sm" accept="image/*">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">MONTHLY SALARY (৳)</label>
                    <input type="number" step="0.01" name="salary" class="form-control form-control-sm" value="{{ old('salary', '0') }}">
                </div>
                <div class="col-md-3">
                    <label class="emp-lbl">ASSIGNED POP (OPTIONAL)</label>
                    <select name="pop_id" class="form-select form-select-sm">
                        <option value="">Head Office (HQ)</option>
                        @foreach($pops as $pop)
                            <option value="{{ $pop->id }}" @selected(old('pop_id') == $pop->id)>{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="d-flex justify-content-end mb-4">
            <button type="submit" class="emp-submit-pill">
                <i class="bi bi-check-circle text-info"></i> Submit
            </button>
        </div>
    </form>

{{-- 9. RESIGN RULE TAB --}}
@elseif($activeTab === 'resign-rule')
    <div class="saas-card p-4 small">
        <h6 class="fw-bold mb-3">Company Resignation &amp; Clearance Policy</h6>
        <ul class="list-group list-group-flush">
            <li class="list-group-item"><strong>1. Mandatory Notice Period:</strong> Permanent technical and billing staff must serve at least <strong>30 days</strong> prior written notice before resignation.</li>
            <li class="list-group-item"><strong>2. Equipment &amp; Router Handover:</strong> All company ONU, optical splicer tools, MikroTik credentials, and cash collections must be cleared before final settlement.</li>
            <li class="list-group-item"><strong>3. Portal Access Revocation:</strong> Upon resignation approval, system login and MikroTik API access are automatically deactivated.</li>
            <li class="list-group-item"><strong>4. Rejoin Eligibility:</strong> Former employees with clean clearance records may be reinstated via the <strong>Rejoin</strong> tab.</li>
        </ul>
    </div>

{{-- 10. RESIGNATION & 11. REJOIN TABS --}}
@elseif($activeTab === 'resignation' || $activeTab === 'rejoin')
    <div class="saas-card p-3">
        <h6 class="fw-bold mb-3">{{ $activeTab === 'resignation' ? 'Active Staff (Mark Resignation)' : 'Inactive / Resigned Staff (Process Rejoin)' }}</h6>
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-hr mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Department</th>
                        <th>Designation</th>
                        <th>Current Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $targetList = $activeTab === 'resignation'
                            ? $allEmployees->where('status', '!=', 'inactive')
                            : $allEmployees->where('status', 'inactive');
                    @endphp
                    @forelse($targetList as $emp)
                        <tr>
                            <td class="fw-bold">{{ $emp->employee_code }}</td>
                            <td>{{ $emp->name }}</td>
                            <td>{{ $emp->department }}</td>
                            <td>{{ $emp->designation }}</td>
                            <td><x-status-badge :status="$emp->status" /></td>
                            <td>
                                <form action="{{ route('employees.update', $emp) }}" method="POST">
                                    @csrf @method('PUT')
                                    @if($activeTab === 'resignation')
                                        <input type="hidden" name="quick_status" value="inactive">
                                        <button type="submit" class="btn btn-danger btn-sm py-0 px-2">Approve Resignation</button>
                                    @else
                                        <input type="hidden" name="quick_status" value="active">
                                        <button type="submit" class="btn btn-success btn-sm py-0 px-2">Rejoin Employee</button>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center py-4 text-muted">No employees found in this category.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

{{-- 7. DEFAULT EMPLOYEE LIST TAB --}}
@else
    <div class="saas-card p-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <form method="GET" action="{{ route('employees.index') }}" class="d-flex gap-2">
                <input type="text" name="search" class="form-control form-control-sm" style="width: 240px;" placeholder="Search code, name, dept..." value="{{ request('search') }}">
                <button type="submit" class="btn btn-navy btn-sm">Search</button>
            </form>
            <a href="{{ route('employees.index', ['tab' => 'add']) }}" class="btn btn-navy btn-sm"><i class="bi bi-person-plus me-1"></i>Add Employee</a>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-hr mb-0">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name &amp; Email</th>
                        <th>Role</th>
                        <th>Department</th>
                        <th>POP</th>
                        <th>Salary (৳)</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($employees as $emp)
                        <tr>
                            <td class="fw-bold">{{ $emp->employee_code }}</td>
                            <td>
                                <div class="fw-semibold">{{ $emp->name }}</div>
                                <div class="text-muted" style="font-size: 0.74rem;">{{ $emp->phone }} &bull; {{ $emp->email }}</div>
                            </td>
                            <td>
                                @if($emp->user?->role)
                                    <span class="badge bg-primary-subtle text-primary">{{ $emp->user->role->display_name }}</span>
                                    <div class="text-muted" style="font-size: 0.7rem;">User: {{ $emp->user->username }}</div>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis">Not Assigned</span>
                                @endif
                            </td>
                            <td>{{ $emp->department }}<div class="text-muted" style="font-size: 0.74rem;">{{ $emp->designation }}</div></td>
                            <td>{{ $emp->pop?->name ?? 'HQ' }}</td>
                            <td class="fw-semibold">৳{{ number_format((float) $emp->salary, 0) }}</td>
                            <td><x-status-badge :status="$emp->status" /></td>
                            <td class="text-end">
                                <a href="{{ route('employees.edit', $emp) }}" class="btn btn-light btn-sm border text-primary"><i class="bi bi-pencil"></i> Edit</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center py-4 text-muted">No employees found. Click <strong>Add Employee</strong> to create one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3"><x-pagination :paginator="$employees" /></div>
    </div>
@endif
@endsection
