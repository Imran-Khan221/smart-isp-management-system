@extends('layouts.app')

@section('title', 'App Users - Smart ISP')

@push('styles')
<style>
    .app-users-tabs {
        display: flex;
        flex-wrap: wrap;
        border-bottom: 1px solid #cbd5e1;
        gap: 4px;
    }
    .app-users-tab {
        padding: 10px 18px;
        font-size: 13px;
        font-weight: 600;
        color: #64748b;
        text-decoration: none;
        border-bottom: 3px solid transparent;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        transition: all 0.15s;
    }
    .app-users-tab:hover { color: #16324f; }
    .app-users-tab.active {
        color: #16324f;
        border-bottom-color: #16324f;
        font-weight: 700;
    }
    .btn-pill-navy {
        background-color: #16324f;
        color: #fff;
        border: none;
        border-radius: 20px;
        padding: 7px 18px;
        font-size: 12.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .btn-pill-navy:hover { background-color: #0e243b; color: #fff; }
    .au-filter-lbl {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        margin-bottom: 4px;
        display: block;
    }
    .table-app-users thead th {
        background-color: #16324f !important;
        color: #fff !important;
        font-size: 12px;
        font-weight: 600;
        text-align: center;
        vertical-align: middle;
        white-space: nowrap;
        border-color: #24476c;
        padding: 10px 8px;
    }
    .table-app-users tbody td {
        font-size: 12.5px;
        text-align: center;
        vertical-align: middle;
        padding: 10px 8px;
    }
    .badge-au-active {
        background-color: #22c55e;
        color: #fff;
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 11px;
        font-weight: 600;
        border: none;
    }
    .badge-au-inactive {
        background-color: #dc2626;
        color: #fff;
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 11px;
        font-weight: 600;
        border: none;
    }
    .badge-au-not-assigned {
        background-color: #eab308;
        color: #fff;
        border-radius: 20px;
        padding: 4px 12px;
        font-size: 11px;
        font-weight: 600;
        border: none;
        display: inline-block;
    }
    .badge-au-default {
        background-color: #0d7490;
        color: #fff;
        border-radius: 20px;
        padding: 5px 14px;
        font-size: 11px;
        font-weight: 600;
        display: inline-block;
        white-space: nowrap;
    }
    .rm-tree-box {
        max-height: 55vh;
        overflow-y: auto;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 12px 16px;
        background: #fff;
    }
    .rm-section-block {
        margin-bottom: 10px;
    }
    .rm-section-row {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 4px 0;
    }
    .rm-section-label {
        font-size: 12px;
        font-weight: 700;
        color: #475569;
        letter-spacing: 0.3px;
        cursor: pointer;
        user-select: none;
        min-width: 240px;
    }
    .rm-children-wrap {
        padding-left: 28px;
        margin-top: 4px;
        border-left: 2px solid #e2e8f0;
        margin-left: 8px;
    }
    .rm-child-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        padding: 5px 0;
        border-bottom: 1px dashed #f1f5f9;
    }
    .rm-child-left {
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: 230px;
    }
    .rm-child-lbl {
        font-size: 11.5px;
        font-weight: 600;
        color: #475569;
        cursor: pointer;
    }
    .rm-sub-btn {
        font-size: 11px;
        font-weight: 600;
        color: #0284c7;
        background: #fff;
        border: 1px solid #38bdf8;
        border-radius: 4px;
        padding: 2px 10px;
        cursor: pointer;
        transition: all 0.12s;
    }
    .rm-sub-btn:hover {
        background: #0284c7;
        color: #fff;
    }
    .rm-level-radios {
        display: flex;
        align-items: center;
        gap: 14px;
        font-size: 12px;
        color: #475569;
    }
    .rm-level-radios label {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        cursor: pointer;
        margin-bottom: 0;
    }
    .rm-sub-overlay {
        position: fixed;
        inset: 0;
        background: rgba(15, 23, 42, 0.55);
        z-index: 1075;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
    }
    .rm-sub-overlay.show {
        display: flex;
    }
    .rm-sub-card {
        background: #fff;
        border-radius: 6px;
        width: 100%;
        max-width: 480px;
        box-shadow: 0 20px 50px rgba(0, 0, 0, 0.3);
        overflow: hidden;
    }
    .rm-sub-header {
        background-color: #16324f;
        color: #fff;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .rm-sub-body {
        padding: 14px 20px;
        max-height: 60vh;
        overflow-y: auto;
    }
    .rm-sub-footer {
        padding: 10px 16px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }
    .nu-wizard-steps {
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        margin-bottom: 10px;
        padding: 0 12px;
    }
    .nu-wizard-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #94a3b8;
        cursor: pointer;
        flex: 1;
    }
    .nu-wizard-step.active {
        color: #16324f;
    }
    .nu-wizard-step.done {
        color: #0284c7;
    }
    .nu-wizard-circle {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #cbd5e1;
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        transition: all 0.2s;
    }
    .nu-wizard-step.active .nu-wizard-circle {
        background: #16324f;
        box-shadow: 0 4px 12px rgba(22, 50, 79, 0.25);
    }
    .nu-wizard-step.done .nu-wizard-circle {
        background: #0284c7;
    }
    .nu-wizard-progress {
        height: 12px;
        background-color: #e2e8f0;
        border-radius: 10px;
        overflow: hidden;
        margin-bottom: 18px;
    }
    .nu-wizard-progress-bar {
        height: 100%;
        background-color: #16324f;
        background-image: linear-gradient(45deg, rgba(255,255,255,.15) 25%, transparent 25%, transparent 50%, rgba(255,255,255,.15) 50%, rgba(255,255,255,.15) 75%, transparent 75%, transparent);
        background-size: 1rem 1rem;
        transition: width 0.25s ease;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
    <div class="d-flex align-items-baseline gap-2">
        <h4 class="fw-bold mb-0"><i class="bi bi-person-badge me-2 text-primary"></i>App Users</h4>
        <span class="text-muted small">All Users of Application</span>
    </div>
    <x-breadcrumbs :items="['System' => route('system.settings', ['tab' => 'system-setup']), 'App Users' => null]" />
</div>

<div class="saas-card p-3">
    {{-- Top Tabs Bar + "+ New User" Pill Button matching Screenshot --}}
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="app-users-tabs">
            <a href="{{ route('system.appUsers', ['tab' => 'users']) }}"
               class="app-users-tab {{ $activeTab === 'users' ? 'active' : '' }}">
                <i class="bi bi-people-fill"></i> Application Users
            </a>
            <a href="{{ route('system.appUsers', ['tab' => 'roles']) }}"
               class="app-users-tab {{ $activeTab === 'roles' ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i> User Roles (Groups)
            </a>
            <a href="{{ route('system.appUsers', ['tab' => 'permissions']) }}"
               class="app-users-tab {{ $activeTab === 'permissions' ? 'active' : '' }}">
                <i class="bi bi-key-fill"></i> Role Modules (Permissions)
            </a>
            <a href="{{ route('system.appUsers', ['tab' => 'portal-menus']) }}"
               class="app-users-tab {{ $activeTab === 'portal-menus' ? 'active' : '' }}">
                <i class="bi bi-display"></i> Client Portal Menus
            </a>
        </div>

        @if(auth()->user()->canPerformAction('roles.manage', 'write'))
            @if($activeTab === 'users')
                <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#newAppUserModal">
                    <i class="bi bi-plus-circle-fill text-info"></i> New User
                </button>
            @elseif($activeTab === 'roles')
                <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#createRoleModal">
                    <i class="bi bi-plus-circle-fill text-info"></i> New Role(Group)
                </button>
            @elseif($activeTab === 'permissions')
                <button type="button" class="btn-pill-navy" id="openNewRoleModuleBtn">
                    <i class="bi bi-plus-circle-fill text-info"></i> New Role Module(Permission)
                </button>
            @endif
        @endif
    </div>

    @if($activeTab === 'users')
        {{-- 3 Dropdown Filters --}}
        <form method="GET" action="{{ route('system.appUsers') }}" class="mb-3">
            <input type="hidden" name="tab" value="users">
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="au-filter-lbl">USER STATUS</label>
                    <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="inactive" @selected(request('status') === 'inactive')>InActive</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="au-filter-lbl">EMPLOYEE</label>
                    <select name="employee_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        @foreach($employees as $emp)
                            <option value="{{ $emp->id }}" @selected((int) request('employee_id') === $emp->id)>{{ $emp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="au-filter-lbl">USER ROLE</label>
                    <select name="role_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Select</option>
                        @foreach($staffRoles as $r)
                            <option value="{{ $r->id }}" @selected((int) request('role_id') === $r->id)>{{ $r->display_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted fw-semibold">SHOW</span>
                    <select name="per_page" class="form-select form-select-sm" style="width: 75px;" onchange="this.form.submit()">
                        @foreach([10, 25, 50, 100] as $pp)
                            <option value="{{ $pp }}" @selected($perPage === $pp)>{{ $pp }}</option>
                        @endforeach
                    </select>
                    <span class="text-muted fw-semibold">ENTRIES</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="text-muted fw-semibold mb-0">SEARCH:</label>
                    <input type="text" name="search" id="appUsersLiveSearch" class="form-control form-control-sm" style="width: 220px;" value="{{ request('search') }}" placeholder="Search username, employee...">
                    @if(request()->hasAny(['status', 'employee_id', 'role_id', 'search']))
                        <a href="{{ route('system.appUsers', ['tab' => 'users']) }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Users Table matching Exact Screenshot Columns --}}
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-app-users mb-0" id="appUsersTable">
                <thead>
                    <tr>
                        <th>Sr.No.</th>
                        <th>User Name</th>
                        <th>Password</th>
                        <th>Status</th>
                        <th>Employee</th>
                        <th>Role/Group</th>
                        <th>Assigned Module</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $idx => $u)
                        @php
                            $isSuperAdmin = $u->role?->name === 'super_admin';
                            $hasCustom = is_array($u->custom_modules) && count($u->custom_modules) > 0;
                            if ($isSuperAdmin) {
                                $moduleLabels = 'All System Modules (Super Admin)';
                            } elseif ($u->isPopUser() && $u->activePop()) {
                                $popObj = $u->activePop();
                                $moduleLabels = $popObj?->full_permission
                                    ? 'Full POP Permission'
                                    : (implode(', ', $popObj?->pop_menus ?? ['POP Scoped Access']) ?: 'POP Scoped Access');
                            } elseif ($hasCustom) {
                                $permNames = \App\Models\Permission::whereIn('key', $u->custom_modules)->pluck('module')->unique()->implode(', ');
                                $moduleLabels = $permNames ?: implode(', ', $u->custom_modules);
                            } elseif (!empty($u->role?->module_matrix['modules'])) {
                                $flatCat = \App\Support\RoleModuleCatalog::flatModules();
                                $mmLabels = [];
                                foreach ($u->role->module_matrix['modules'] as $mk => $lvl) {
                                    $mmLabels[] = ucwords(strtolower($flatCat[$mk]['label'] ?? $mk));
                                }
                                $moduleLabels = implode(', ', $mmLabels);
                            } else {
                                $mods = $u->role?->permissions?->pluck('module')->unique()->values()->all() ?? [];
                                $moduleLabels = ! empty($mods) ? implode(', ', $mods) : 'No modules assigned';
                            }
                            $pwInfoId = 'au-pw-'.$u->id;
                        @endphp
                        <tr>
                            <td>{{ ($users->firstItem() ?? 1) + $idx }}</td>
                            <td class="fw-semibold">{{ $u->username }}</td>
                            <td>
                                <span id="{{ $pwInfoId }}-dots" class="fw-bold">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                                <span id="{{ $pwInfoId }}-hint" class="d-none text-muted small">Hashed (Click edit to reset)</span>
                                <button type="button" class="btn btn-link p-0 ms-1 text-info"
                                        onclick="document.getElementById('{{ $pwInfoId }}-dots').classList.toggle('d-none'); document.getElementById('{{ $pwInfoId }}-hint').classList.toggle('d-none');"
                                        title="Password Status">
                                    <i class="bi bi-eye-fill"></i>
                                </button>
                            </td>
                            <td>
                                @if($u->id !== auth()->id())
                                    <form action="{{ route('system.appUsers.toggle', $u) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="{{ $u->status === 'active' ? 'badge-au-active' : 'badge-au-inactive' }}" title="Click to toggle status">
                                            {{ $u->status === 'active' ? 'Active' : 'InActive' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="badge-au-active">Active</span>
                                @endif
                            </td>
                            <td>{{ $u->employee?->name ?? $u->name }}</td>
                            <td><span class="fw-semibold">{{ $u->role?->display_name ?? '-' }}</span></td>
                            <td style="white-space: normal; max-width: 280px;">{{ Str::limit($moduleLabels, 65) }}</td>
                            <td class="text-nowrap">
                                <button type="button"
                                        class="btn btn-link p-0 text-success me-2 edit-app-user-btn"
                                        data-url="{{ route('system.appUsers.update', $u) }}"
                                        data-name="{{ $u->name }}"
                                        data-username="{{ $u->username }}"
                                        data-email="{{ $u->email }}"
                                        data-phone="{{ $u->phone }}"
                                        data-role="{{ $u->role_id }}"
                                        data-employee="{{ $u->employee?->id ?? '' }}"
                                        data-status="{{ $u->status }}"
                                        data-custom-modules='@json($u->custom_modules ?? [])'
                                        title="View / Edit User">
                                    <i class="bi bi-eye-fill fs-6"></i>
                                </button>
                                @if(!$isSuperAdmin && $u->id !== auth()->id() && auth()->user()->canPerformAction('roles.manage', 'full'))
                                    <form action="{{ route('system.appUsers.destroy', $u) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete user {{ $u->username }}?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-link p-0 text-danger" title="Delete User">
                                            <i class="bi bi-trash-fill fs-6"></i>
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-4 text-muted">No application users matched your filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3"><x-pagination :paginator="$users" /></div>

    @elseif($activeTab === 'roles')
        {{-- Tab 2: User Roles (Groups) matching Screenshot --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 78px;" onchange="window.location='{{ route('system.appUsers', ['tab' => 'roles']) }}&per_page='+this.value">
                    @foreach([10, 25, 50, 100] as $opt)
                        <option value="{{ $opt }}" @selected($perPage == $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SEARCH:</span>
                <input type="text" id="rolesLiveSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Role name, RedirectURL...">
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-bordered table-hover table-app-users mb-0" id="rolesTable">
                <thead>
                    <tr>
                        <th style="width: 70px;">Sr.No.</th>
                        <th>Name</th>
                        <th>Status</th>
                        <th>RedirectURL</th>
                        <th>CreatedBy</th>
                        <th>CreatedOn</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $rIdx => $role)
                        @php
                            $isLockedRole = in_array($role->name, ['super_admin', 'admin', 'customer', 'pop_user'], true);
                            $roleStatus = $role->status ?: ($role->permissions->isNotEmpty() ? 'active' : 'not_assigned');
                        @endphp
                        <tr>
                            <td>{{ $rIdx + 1 }}</td>
                            <td class="fw-semibold">{{ $role->display_name }}</td>
                            <td>
                                @if($roleStatus === 'active')
                                    <span class="badge-au-active">Active</span>
                                @elseif($roleStatus === 'inactive')
                                    <span class="badge-au-inactive">Inactive</span>
                                @else
                                    <span class="badge-au-not-assigned">Not Assigned</span>
                                @endif
                            </td>
                            <td>{{ $role->redirect_url ?: '' }}</td>
                            <td>{{ $role->created_by ?: ($isLockedRole ? '' : 'admin') }}</td>
                            <td>{{ $role->created_at ? $role->created_at->format('d-M-Y') : '' }}</td>
                            <td class="text-nowrap">
                                @if($isLockedRole)
                                    <span class="badge-au-default">Default(Can't Edit/Delete)</span>
                                @else
                                    @if(auth()->user()->canPerformAction('roles.manage', 'write'))
                                        <button type="button" class="btn btn-link p-0 text-success me-2 edit-role-btn"
                                                title="Edit Role"
                                                data-url="{{ route('system.roles.update', $role) }}"
                                                data-name="{{ $role->display_name }}"
                                                data-redirect="{{ $role->redirect_url ?? '' }}"
                                                data-status="{{ $roleStatus }}"
                                                data-description="{{ $role->description ?? '' }}">
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </button>
                                    @endif
                                    @if(auth()->user()->canPerformAction('roles.manage', 'full'))
                                        <form action="{{ route('system.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete role {{ $role->display_name }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger" title="Delete Role">
                                                <i class="bi bi-trash-fill fs-6"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted py-4">No user roles found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @elseif($activeTab === 'permissions')
        {{-- Tab 3: Role Modules (Permissions) matching Screenshot --}}
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2 small">
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SHOW</span>
                <select class="form-select form-select-sm" style="width: 78px;" onchange="window.location='{{ route('system.appUsers', ['tab' => 'permissions']) }}&per_page='+this.value">
                    @foreach([10, 25, 50, 100] as $opt)
                        <option value="{{ $opt }}" @selected($perPage == $opt)>{{ $opt }}</option>
                    @endforeach
                </select>
                <span class="text-muted fw-semibold">ENTRIES</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="text-muted fw-semibold">SEARCH:</span>
                <input type="text" id="roleModulesLiveSearch" class="form-control form-control-sm" style="width: 220px;" placeholder="Role, Module, Permission...">
            </div>
        </div>

        @php
            $flatCatalog = \App\Support\RoleModuleCatalog::flatModules();
        @endphp
        <div class="table-responsive">
            <table class="table table-bordered table-hover table-app-users mb-0" id="roleModulesTable">
                <thead>
                    <tr>
                        <th style="width: 70px;">Sr.No.</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Modules</th>
                        <th>Permissions</th>
                        <th>CreatedBy</th>
                        <th>CreatedOn</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roles as $rmIdx => $role)
                        @php
                            $isLockedRole = in_array($role->name, ['super_admin', 'admin', 'customer', 'pop_user'], true);
                            $matrix = is_array($role->module_matrix) ? $role->module_matrix : [];
                            $modMap = $matrix['modules'] ?? [];
                            $subMap = $matrix['sub_permissions'] ?? [];

                            $modLabels = [];
                            foreach ($modMap as $mk => $lvl) {
                                $modLabels[] = ucwords(strtolower($flatCatalog[$mk]['label'] ?? $mk));
                            }
                            if (empty($modLabels) && $role->name === 'super_admin') {
                                $modLabels = ['All Application Modules'];
                            } elseif (empty($modLabels) && $role->permissions->isNotEmpty()) {
                                $modLabels = $role->permissions->pluck('module')->unique()->map(fn ($m) => ucfirst((string) $m))->values()->all();
                            }

                            $permLabels = [];
                            foreach ($subMap as $catKey => $items) {
                                foreach ((array) $items as $lbl) {
                                    $permLabels[] = ucwords(strtolower((string) $lbl));
                                }
                            }
                            if (empty($permLabels) && !empty($modMap)) {
                                foreach ($modMap as $mk => $lvl) {
                                    $permLabels[] = ucwords(strtolower($flatCatalog[$mk]['label'] ?? $mk)).' ('.strtoupper((string) $lvl).')';
                                }
                            } elseif (empty($permLabels) && $role->permissions->isNotEmpty()) {
                                $permLabels = $role->permissions->pluck('display_name')->all();
                            }

                            $modulesSummary = implode(', ', $modLabels);
                            $permsSummary = implode(', ', $permLabels);
                            $rmStatus = ($role->status === 'active' || !empty($modMap) || ($isLockedRole && $role->permissions->isNotEmpty()))
                                ? ($role->status ?: 'active')
                                : 'not_assigned';
                        @endphp
                        <tr>
                            <td>{{ $rmIdx + 1 }}</td>
                            <td class="fw-semibold">{{ $role->display_name }}</td>
                            <td>
                                @if($rmStatus === 'active')
                                    <span class="badge-au-active">Active</span>
                                @elseif($rmStatus === 'inactive')
                                    <span class="badge-au-inactive">Inactive</span>
                                @else
                                    <span class="badge-au-not-assigned">Not Assigned</span>
                                @endif
                            </td>
                            <td title="{{ $modulesSummary }}" style="max-width: 220px;">
                                {{ \Illuminate\Support\Str::limit($modulesSummary ?: '-', 38) }}
                            </td>
                            <td title="{{ $permsSummary }}" style="max-width: 240px;">
                                {{ \Illuminate\Support\Str::limit($permsSummary ?: '-', 42) }}
                            </td>
                            <td>{{ $role->created_by ?: ($isLockedRole ? '' : 'admin') }}</td>
                            <td>{{ $role->module_matrix ? ($role->updated_at?->format('d/m/Y') ?? '') : ($role->created_at?->format('d/m/Y') ?? '') }}</td>
                            <td class="text-nowrap">
                                @if($isLockedRole)
                                    <span class="badge-au-default">Default(Can't Edit/Delete)</span>
                                @else
                                    @if(auth()->user()->canPerformAction('roles.manage', 'write'))
                                        <button type="button" class="btn btn-link p-0 text-success me-2 edit-role-module-btn"
                                                title="Edit Role Module & Permissions"
                                                data-role-id="{{ $role->id }}"
                                                data-role-name="{{ $role->display_name }}"
                                                data-matrix='@json($matrix ?: new \stdClass())'>
                                            <i class="bi bi-pencil-square fs-6"></i>
                                        </button>
                                    @endif
                                    @if(auth()->user()->canPerformAction('roles.manage', 'full'))
                                        <form action="{{ route('system.roleModules.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Clear assigned modules & permissions for {{ $role->display_name }}?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-link p-0 text-danger" title="Delete Role Modules">
                                                <i class="bi bi-trash-fill fs-6"></i>
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

    @elseif($activeTab === 'portal-menus')
        {{-- Tab 4: Client Portal Menus --}}
        <div class="border rounded p-4 small" style="max-width: 720px;">
            <h6 class="fw-bold mb-1"><i class="bi bi-display text-primary me-1"></i>Customer Self-Service Portal Menus</h6>
            <p class="text-muted mb-3">Control which sidebar menu items are visible to customers logged into the Client Portal.</p>
            <form action="{{ route('system.portalMenus.update') }}" method="POST">
                @csrf @method('PUT')
                <div class="row g-3 mb-4">
                    @foreach($portalMenus as $mKey => $mMeta)
                        <div class="col-md-6">
                            <label class="d-flex align-items-center justify-content-between p-3 border rounded bg-light cursor-pointer">
                                <span class="fw-semibold"><i class="bi {{ $mMeta['icon'] }} me-2 text-primary"></i>{{ $mMeta['label'] }}</span>
                                <input class="form-check-input" type="checkbox" name="portal_menus[]" value="{{ $mKey }}" @checked($mMeta['enabled'])>
                            </label>
                        </div>
                    @endforeach
                </div>
                <button type="submit" class="btn btn-navy btn-sm px-4">Save Client Portal Menus</button>
            </form>
        </div>
    @endif
</div>

{{-- Create New User (3-Step Wizard Modal matching Screenshots) --}}
<div class="modal fade" id="newAppUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 540px;">
        <form action="{{ route('system.appUsers.store') }}" method="POST" id="newAppUserWizardForm" class="modal-content" autocomplete="off">
            @csrf
            <div class="modal-header text-white justify-content-center position-relative" style="background-color: #16324f;">
                <h5 class="modal-title fw-bold">Create New User</h5>
                <button type="button" class="btn-close btn-close-white position-absolute end-0 me-3" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                {{-- 3-Step Stepper --}}
                <div class="nu-wizard-steps">
                    <div class="nu-wizard-step active" data-step="1" onclick="goToNuStep(1)">
                        <div class="nu-wizard-circle"><i class="bi bi-person-fill"></i></div>
                        <span>User Info</span>
                    </div>
                    <div class="nu-wizard-step" data-step="2" onclick="goToNuStep(2)">
                        <div class="nu-wizard-circle"><i class="bi bi-briefcase-fill"></i></div>
                        <span>Employee Assign</span>
                    </div>
                    <div class="nu-wizard-step" data-step="3" onclick="goToNuStep(3)">
                        <div class="nu-wizard-circle"><i class="bi bi-grid-fill"></i></div>
                        <span>User Role(Group)</span>
                    </div>
                </div>
                <div class="nu-wizard-progress">
                    <div class="nu-wizard-progress-bar" id="nuProgressBar" style="width: 33.33%;"></div>
                </div>

                <div class="alert alert-danger py-2 px-3 small d-none mb-3" id="nuWizardError"></div>

                {{-- Step 1: User Information --}}
                <div class="nu-step-pane" id="nuStepPane1">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold text-primary-emphasis mb-0 fs-6">User Information</h6>
                        <span class="text-secondary fw-semibold">Step 1 - 3</span>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">USER NAME: <span class="text-danger">*</span></label>
                        <input type="text" name="username" id="nuUsername" class="form-control form-control-sm"
                               autocomplete="new-username" readonly onfocus="this.removeAttribute('readonly')" required>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">PASSWORD: <span class="text-danger">*</span></label>
                        <input type="password" name="password" id="nuPassword" class="form-control form-control-sm"
                               minlength="6" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" required>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">CONFIRM PASSWORD: <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" id="nuPasswordConfirm" class="form-control form-control-sm"
                               minlength="6" autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly')" required>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">ACTIVITY STATUS: <span class="text-danger">*</span></label>
                        <select name="status" id="nuStatus" class="form-select form-select-sm" required>
                            <option value="">Select</option>
                            <option value="active">Active</option>
                            <option value="inactive">InActive</option>
                        </select>
                    </div>
                    <div class="d-flex justify-content-end pt-2">
                        <button type="button" class="btn btn-navy btn-sm rounded-3 px-4" onclick="nextFromNuStep1()">Next</button>
                    </div>
                </div>

                {{-- Step 2: Employee Assign --}}
                <div class="nu-step-pane d-none" id="nuStepPane2">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold text-primary-emphasis mb-0 fs-6">Employee Assign</h6>
                        <span class="text-secondary fw-semibold">Step 2 - 3</span>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">SELECT EMPLOYEE <span class="text-danger">*</span></label>
                        <select name="employee_id" id="nuEmployeeId" class="form-select form-select-sm">
                            <option value="">Select</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}"
                                        data-name="{{ $emp->name }}"
                                        data-email="{{ $emp->email ?? '' }}"
                                        data-phone="{{ $emp->phone ?? '' }}">
                                    {{ $emp->name }} ({{ $emp->employee_code }}) - {{ $emp->designation }}
                                </option>
                            @endforeach
                        </select>
                        <div class="text-muted mt-1" style="font-size: 11px;">Employees created under <strong>HR &amp; Payroll &rarr; Add Employee</strong> appear here.</div>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">FULL NAME <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="nuFullName" class="form-control form-control-sm" placeholder="Auto-filled from selected employee" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-md-6">
                            <label class="au-filter-lbl">EMAIL</label>
                            <input type="email" name="email" id="nuEmail" class="form-control form-control-sm" placeholder="Optional">
                        </div>
                        <div class="col-md-6">
                            <label class="au-filter-lbl">PHONE</label>
                            <input type="text" name="phone" id="nuPhone" class="form-control form-control-sm" placeholder="Auto-filled">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between pt-2">
                        <button type="button" class="btn btn-light btn-sm border px-3" onclick="goToNuStep(1)">Previous</button>
                        <button type="button" class="btn btn-navy btn-sm rounded-3 px-4" onclick="nextFromNuStep2()">Next</button>
                    </div>
                </div>

                {{-- Step 3: User Role(Group) --}}
                <div class="nu-step-pane d-none" id="nuStepPane3">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold text-primary-emphasis mb-0 fs-6">User Role(Group)</h6>
                        <span class="text-secondary fw-semibold">Step 3 - 3</span>
                    </div>
                    <div class="mb-3">
                        <label class="au-filter-lbl">USER ROLE(GROUP): <span class="text-danger">*</span></label>
                        <select name="role_id" id="nuRoleId" class="form-select form-select-sm" required>
                            <option value="">Select</option>
                            @foreach($staffRoles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name }}</option>
                            @endforeach
                        </select>
                        <div class="text-muted mt-1" style="font-size: 11px;">Upon login, this user will only see and access modules permitted for this Role(Group).</div>
                    </div>

                    <div class="border-top pt-2 mb-3">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="override_modules" value="1" id="nuOverrideCheck" onchange="document.getElementById('nuCustomModsBox').classList.toggle('d-none', !this.checked)">
                            <label class="form-check-label fw-semibold text-primary" for="nuOverrideCheck" style="font-size: 11.5px;">
                                Override Role Modules for this specific user (optional)
                            </label>
                        </div>
                        <div id="nuCustomModsBox" class="row g-2 d-none" style="max-height: 180px; overflow-y: auto;">
                            @foreach($permissionsByModule as $module => $perms)
                                <div class="col-md-6">
                                    <div class="p-2 border rounded bg-light h-100">
                                        <div class="fw-bold text-uppercase text-muted mb-1" style="font-size: 10px;">{{ $module }}</div>
                                        @foreach($perms as $perm)
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="custom_modules[]" value="{{ $perm->key }}" id="nu_pm_{{ $perm->id }}">
                                                <label class="form-check-label" for="nu_pm_{{ $perm->id }}">{{ $perm->display_name }}</label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="d-flex justify-content-between pt-2">
                        <button type="button" class="btn btn-light btn-sm border px-3" onclick="goToNuStep(2)">Previous</button>
                        <button type="submit" class="btn btn-navy btn-sm rounded-3 px-4">Submit</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

{{-- Edit App User Modal --}}
<div class="modal fade" id="editAppUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="" method="POST" id="editAppUserForm" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h5 class="modal-title fw-bold">Edit Application User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="au-filter-lbl">FULL NAME *</label>
                        <input type="text" name="name" id="euName" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="au-filter-lbl">USER NAME *</label>
                        <input type="text" name="username" id="euUsername" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">EMAIL</label>
                        <input type="email" name="email" id="euEmail" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">PHONE</label>
                        <input type="text" name="phone" id="euPhone" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">NEW PASSWORD (OPTIONAL)</label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" placeholder="Leave blank to keep">
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">USER ROLE / GROUP *</label>
                        <select name="role_id" id="euRole" class="form-select form-select-sm" required>
                            @foreach($staffRoles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">LINK EMPLOYEE</label>
                        <select name="employee_id" id="euEmployee" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">STATUS</label>
                        <select name="status" id="euStatus" class="form-select form-select-sm">
                            <option value="active">Active</option>
                            <option value="inactive">InActive</option>
                        </select>
                    </div>
                </div>

                <div class="border-top pt-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="override_modules" value="1" id="euOverrideCheck" onchange="document.getElementById('euCustomModsBox').classList.toggle('d-none', !this.checked)">
                        <label class="form-check-label fw-bold text-primary" for="euOverrideCheck">
                            Override Role Modules for this specific user
                        </label>
                    </div>
                    <div id="euCustomModsBox" class="row g-2 d-none">
                        @foreach($permissionsByModule as $module => $perms)
                            <div class="col-md-4">
                                <div class="p-2 border rounded bg-light h-100">
                                    <div class="fw-bold text-uppercase text-muted mb-1" style="font-size: 10px;">{{ $module }}</div>
                                    @foreach($perms as $perm)
                                        <div class="form-check">
                                            <input class="form-check-input eu-mod-cb" type="checkbox" name="custom_modules[]" value="{{ $perm->key }}" id="eu_pm_{{ $perm->id }}">
                                            <label class="form-check-label" for="eu_pm_{{ $perm->id }}">{{ $perm->display_name }}</label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Update User</button>
            </div>
        </form>
    </div>
</div>

{{-- Create Role(Group) Modal --}}
<div class="modal fade" id="createRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('system.roles.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h5 class="modal-title fw-bold">Create New Role(Group)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                <div class="mb-3">
                    <label class="au-filter-lbl">NAME <span class="text-danger">*</span></label>
                    <input type="text" name="display_name" class="form-control form-control-sm" placeholder="e.g. Support and Bill" required>
                </div>
                <div class="mb-3">
                    <label class="au-filter-lbl">REDIRECT URL</label>
                    <input type="text" name="redirect_url" class="form-control form-control-sm" placeholder="e.g. /clients or /dashboard (optional)">
                </div>
                <div class="mb-3">
                    <label class="au-filter-lbl">STATUS</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="active">Active</option>
                        <option value="not_assigned">Not Assigned</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="au-filter-lbl">DESCRIPTION</label>
                    <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Optional scope description"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Save Role</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit Role(Group) Modal --}}
<div class="modal fade" id="editRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="" method="POST" id="editRoleForm" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h5 class="modal-title fw-bold">Edit Role(Group)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                <div class="mb-3">
                    <label class="au-filter-lbl">NAME <span class="text-danger">*</span></label>
                    <input type="text" name="display_name" id="erName" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="au-filter-lbl">REDIRECT URL</label>
                    <input type="text" name="redirect_url" id="erRedirect" class="form-control form-control-sm" placeholder="/clients (optional)">
                </div>
                <div class="mb-3">
                    <label class="au-filter-lbl">STATUS</label>
                    <select name="status" id="erStatus" class="form-select form-select-sm">
                        <option value="active">Active</option>
                        <option value="not_assigned">Not Assigned</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="au-filter-lbl">DESCRIPTION</label>
                    <textarea name="description" id="erDesc" rows="2" class="form-control form-control-sm"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Update Role</button>
            </div>
        </form>
    </div>
</div>

{{-- Create / Edit Role Module(Permission) Modal matching Screenshots 2-15 --}}
<div class="modal fade" id="roleModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('system.roleModules.store') }}" method="POST" id="roleModuleForm" class="modal-content">
            @csrf
            <div class="modal-header text-white justify-content-center position-relative" style="background-color: #16324f;">
                <h5 class="modal-title fw-bold" id="rmModalTitle">Create New Role Module(Permission)</h5>
                <button type="button" class="btn-close btn-close-white position-absolute end-0 me-3" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                <div class="mb-3">
                    <label class="au-filter-lbl">USER ROLE(GROUP)<span class="text-danger">*</span></label>
                    <select name="role_id" id="rmRoleId" class="form-select form-select-sm" required>
                        <option value="">Select</option>
                        @foreach($staffRoles as $sr)
                            @if(!in_array($sr->name, ['super_admin', 'customer'], true))
                                <option value="{{ $sr->id }}">{{ $sr->display_name }}</option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <label class="au-filter-lbl mb-2">MODULE PERMISSIONS<span class="text-danger">*</span></label>
                <div class="rm-tree-box" id="rmTreeContainer">
                    @foreach($roleModuleSections as $sec)
                        @php $hasChildren = !empty($sec['children']); @endphp
                        <div class="rm-section-block" data-section-block="{{ $sec['key'] }}">
                            <div class="rm-section-row">
                                @if($hasChildren)
                                    <input type="checkbox"
                                           class="form-check-input mt-0 rm-parent-cb"
                                           id="rm_sec_{{ $sec['key'] }}"
                                           data-section="{{ $sec['key'] }}"
                                           autocomplete="off">
                                    <label class="rm-section-label mb-0 rm-toggle-children" for="rm_sec_{{ $sec['key'] }}" data-section="{{ $sec['key'] }}">
                                        {{ $sec['label'] }}
                                    </label>
                                @else
                                    <input type="checkbox"
                                           class="form-check-input mt-0 rm-leaf-cb"
                                           id="rm_mod_{{ $sec['key'] }}"
                                           name="modules[{{ $sec['key'] }}]"
                                           value="full"
                                           data-mod-key="{{ $sec['key'] }}"
                                           autocomplete="off">
                                    <label class="rm-section-label mb-0" for="rm_mod_{{ $sec['key'] }}">{{ $sec['label'] }}</label>
                                    @if(!empty($sec['modal']))
                                        <button type="button" class="rm-sub-btn" onclick="openSubPermModal('{{ $sec['modal'] }}')">
                                            {{ $sec['modal_btn'] ?? 'Click to Assign Module Permissions?' }}
                                            <span class="badge bg-primary ms-1 d-none rm-sub-count" data-sub-badge="{{ $sec['modal'] }}">0</span>
                                        </button>
                                    @endif
                                @endif
                            </div>

                            @if($hasChildren)
                                <div class="rm-children-wrap d-none" id="rm_children_{{ $sec['key'] }}">
                                    @foreach($sec['children'] as $child)
                                        <div class="rm-child-row">
                                            <div class="rm-child-left">
                                                @if(($child['mode'] ?? '') === 'modal')
                                                    <input type="checkbox"
                                                           class="form-check-input mt-0 rm-child-modal-cb"
                                                           id="rm_mod_{{ $child['key'] }}"
                                                           name="modules[{{ $child['key'] }}]"
                                                           value="full"
                                                           data-section="{{ $sec['key'] }}"
                                                           data-mod-key="{{ $child['key'] }}"
                                                           autocomplete="off">
                                                @else
                                                    <input type="checkbox"
                                                           class="form-check-input mt-0 rm-child-level-cb"
                                                           id="rm_chk_{{ $child['key'] }}"
                                                           data-section="{{ $sec['key'] }}"
                                                           data-mod-key="{{ $child['key'] }}"
                                                           autocomplete="off">
                                                @endif
                                                <label class="rm-child-lbl mb-0" for="{{ ($child['mode'] ?? '') === 'modal' ? 'rm_mod_'.$child['key'] : 'rm_chk_'.$child['key'] }}">
                                                    {{ $child['label'] }}
                                                </label>
                                            </div>

                                            @if(($child['mode'] ?? '') === 'modal' && !empty($child['modal']))
                                                <button type="button" class="rm-sub-btn" onclick="openSubPermModal('{{ $child['modal'] }}')">
                                                    {{ $child['modal_btn'] ?? 'Click to Assign Module Permissions?' }}
                                                    <span class="badge bg-primary ms-1 d-none rm-sub-count" data-sub-badge="{{ $child['modal'] }}">0</span>
                                                </button>
                                            @else
                                                <div class="rm-level-radios">
                                                    <label>
                                                        <input type="radio" class="form-check-input rm-level-radio"
                                                               name="modules[{{ $child['key'] }}]"
                                                               value="full"
                                                               data-section="{{ $sec['key'] }}"
                                                               data-mod-key="{{ $child['key'] }}"
                                                               autocomplete="off">
                                                        Full
                                                    </label>
                                                    <label>
                                                        <input type="radio" class="form-check-input rm-level-radio"
                                                               name="modules[{{ $child['key'] }}]"
                                                               value="write"
                                                               data-section="{{ $sec['key'] }}"
                                                               data-mod-key="{{ $child['key'] }}"
                                                               autocomplete="off">
                                                        Write
                                                    </label>
                                                    <label>
                                                        <input type="radio" class="form-check-input rm-level-radio"
                                                               name="modules[{{ $child['key'] }}]"
                                                               value="read"
                                                               data-section="{{ $sec['key'] }}"
                                                               data-mod-key="{{ $child['key'] }}"
                                                               autocomplete="off">
                                                        Read
                                                    </label>
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Hidden inputs storing sub-permission selections --}}
                <div id="rmSubInputsContainer"></div>
            </div>
            <div class="modal-footer justify-content-between px-4">
                <button type="button" class="btn btn-outline-danger rounded-pill px-4 btn-sm fw-semibold" id="rmResetClearBtn">
                    Reset/Clear
                </button>
                <button type="submit" class="btn btn-outline-dark rounded-pill px-4 btn-sm fw-semibold">
                    Save &amp; Exit
                </button>
            </div>
        </form>
    </div>
</div>

{{-- Stacked Sub-Permission Modal Overlay (All Permissions of DashBoard, New Request, Client List, Common Permissions, etc.) --}}
<div class="rm-sub-overlay" id="rmSubPermOverlay" aria-hidden="true">
    <div class="rm-sub-card">
        <div class="rm-sub-header">
            <h6 class="fw-bold mb-0 mx-auto" id="rmSubModalTitle">All Permissions</h6>
            <button type="button" class="btn-close btn-close-white btn-sm" onclick="closeSubPermModal()"></button>
        </div>
        <div class="rm-sub-body small" id="rmSubModalBody"></div>
        <div class="rm-sub-footer">
            <button type="button" class="btn btn-danger btn-sm rounded-pill px-4" onclick="closeSubPermModal()">Close</button>
            <button type="button" class="btn btn-primary btn-sm rounded-pill px-4" onclick="saveSubPermModal()">Save</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
const RM_SUB_CATALOG = @json($subPermissionModals);
let rmSubSelections = {};
let rmActiveSubCategory = null;

function syncRmSubHiddenInputs() {
    const container = document.getElementById('rmSubInputsContainer');
    if (!container) return;
    container.innerHTML = '';

    Object.entries(rmSubSelections).forEach(([catKey, items]) => {
        const clean = Array.isArray(items) ? items : [];
        clean.forEach(item => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = `sub_permissions[${catKey}][]`;
            inp.value = item;
            container.appendChild(inp);
        });

        const badge = document.querySelector(`[data-sub-badge="${catKey}"]`);
        if (badge) {
            badge.textContent = clean.length;
            badge.classList.toggle('d-none', clean.length === 0);
        }
    });
}

function resetRoleModuleForm(clearRole = true) {
    if (clearRole) {
        const sel = document.getElementById('rmRoleId');
        if (sel) sel.value = '';
    }
    document.querySelectorAll('#rmTreeContainer input[type="checkbox"]').forEach(cb => {
        cb.checked = false;
    });
    document.querySelectorAll('#rmTreeContainer input[type="radio"]').forEach(r => {
        r.checked = false;
    });
    document.querySelectorAll('.rm-children-wrap').forEach(w => {
        w.classList.add('d-none');
    });
    document.querySelectorAll('[data-sub-badge]').forEach(b => {
        b.textContent = '0';
        b.classList.add('d-none');
    });
    rmSubSelections = {};
    syncRmSubHiddenInputs();
}

function openSubPermModal(catKey) {
    const def = RM_SUB_CATALOG[catKey];
    if (!def) return;
    rmActiveSubCategory = catKey;

    document.getElementById('rmSubModalTitle').textContent = def.title;
    const body = document.getElementById('rmSubModalBody');
    const selected = Array.isArray(rmSubSelections[catKey]) ? rmSubSelections[catKey] : [];

    let html = '';
    def.items.forEach((item, idx) => {
        const isChecked = selected.includes(item) ? 'checked' : '';
        const id = `rm_sub_item_${catKey}_${idx}`;
        html += `<div class="form-check py-1 border-bottom border-light">
            <input class="form-check-input rm-sub-item-cb" type="checkbox" value="${item.replace(/"/g, '&quot;')}" id="${id}" ${isChecked}>
            <label class="form-check-label fw-semibold text-secondary" for="${id}" style="font-size:11.5px;">${item}</label>
        </div>`;
    });
    body.innerHTML = html;
    document.getElementById('rmSubPermOverlay').classList.add('show');
}

function closeSubPermModal() {
    document.getElementById('rmSubPermOverlay').classList.remove('show');
    rmActiveSubCategory = null;
}

function saveSubPermModal() {
    if (!rmActiveSubCategory) return;
    const checked = [];
    document.querySelectorAll('#rmSubModalBody .rm-sub-item-cb:checked').forEach(cb => {
        checked.push(cb.value);
    });
    rmSubSelections[rmActiveSubCategory] = checked;

    // Auto-check parent modal leaf if user selected sub-permissions inside it
    const catToMod = {
        dashboard_cards: 'rm_mod_dashboard',
        new_request: 'rm_mod_client_new_request',
        add_new: 'rm_mod_client_add_new',
        client_list: 'rm_mod_client_list',
        left_client: 'rm_mod_client_left',
        portal_manage: 'rm_mod_client_portal_manage',
        billing_list: 'rm_mod_billing_list',
        common: 'rm_mod_common'
    };
    const modCbId = catToMod[rmActiveSubCategory];
    if (modCbId && checked.length > 0) {
        const cb = document.getElementById(modCbId);
        if (cb) {
            cb.checked = true;
            if (cb.dataset.section) {
                const secCb = document.getElementById(`rm_sec_${cb.dataset.section}`);
                if (secCb) secCb.checked = true;
                document.getElementById(`rm_children_${cb.dataset.section}`)?.classList.remove('d-none');
            }
        }
    }

    syncRmSubHiddenInputs();
    closeSubPermModal();
}

function showNuErr(msg) {
    const box = document.getElementById('nuWizardError');
    if (!box) return;
    if (!msg) {
        box.textContent = '';
        box.classList.add('d-none');
    } else {
        box.textContent = msg;
        box.classList.remove('d-none');
    }
}

function goToNuStep(step) {
    showNuErr('');
    [1, 2, 3].forEach(s => {
        document.getElementById(`nuStepPane${s}`)?.classList.toggle('d-none', s !== step);
        const tab = document.querySelector(`.nu-wizard-step[data-step="${s}"]`);
        if (tab) {
            tab.classList.toggle('active', s === step);
            tab.classList.toggle('done', s < step);
        }
    });
    const bar = document.getElementById('nuProgressBar');
    if (bar) bar.style.width = `${(step / 3) * 100}%`;
}

function nextFromNuStep1() {
    const uname = (document.getElementById('nuUsername')?.value || '').trim();
    const pwd = document.getElementById('nuPassword')?.value || '';
    const cpwd = document.getElementById('nuPasswordConfirm')?.value || '';
    const st = document.getElementById('nuStatus')?.value || '';

    if (!uname) { showNuErr('Please enter User Name.'); return; }
    if (pwd.length < 6) { showNuErr('Password must be at least 6 characters.'); return; }
    if (pwd !== cpwd) { showNuErr('Password and Confirm Password do not match.'); return; }
    if (!st) { showNuErr('Please select Activity Status.'); return; }
    goToNuStep(2);
}

function nextFromNuStep2() {
    const fname = (document.getElementById('nuFullName')?.value || '').trim();
    if (!fname) { showNuErr('Please select an Employee or enter Full Name.'); return; }
    goToNuStep(3);
}

document.addEventListener('DOMContentLoaded', function () {
    document.getElementById('newAppUserModal')?.addEventListener('show.bs.modal', function () {
        document.getElementById('newAppUserWizardForm')?.reset();
        ['nuUsername', 'nuPassword', 'nuPasswordConfirm', 'nuFullName', 'nuEmail', 'nuPhone'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        document.getElementById('nuStatus').value = '';
        document.getElementById('nuEmployeeId').value = '';
        document.getElementById('nuRoleId').value = '';
        goToNuStep(1);
    });

    document.getElementById('nuEmployeeId')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) return;
        document.getElementById('nuFullName').value = opt.dataset.name || '';
        document.getElementById('nuEmail').value = opt.dataset.email || '';
        document.getElementById('nuPhone').value = opt.dataset.phone || '';
    });

    document.querySelectorAll('.edit-app-user-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editAppUserForm').action = this.dataset.url;
            document.getElementById('euName').value = this.dataset.name || '';
            document.getElementById('euUsername').value = this.dataset.username || '';
            document.getElementById('euEmail').value = this.dataset.email || '';
            document.getElementById('euPhone').value = this.dataset.phone || '';
            document.getElementById('euRole').value = this.dataset.role || '';
            document.getElementById('euEmployee').value = this.dataset.employee || '';
            document.getElementById('euStatus').value = this.dataset.status || 'active';

            const mods = JSON.parse(this.dataset.customModules || '[]');
            const hasCustom = Array.isArray(mods) && mods.length > 0;
            const ovCheck = document.getElementById('euOverrideCheck');
            ovCheck.checked = hasCustom;
            document.getElementById('euCustomModsBox').classList.toggle('d-none', !hasCustom);
            document.querySelectorAll('.eu-mod-cb').forEach(cb => {
                cb.checked = mods.includes(cb.value);
            });

            new bootstrap.Modal(document.getElementById('editAppUserModal')).show();
        });
    });

    // Edit Role(Group)
    document.querySelectorAll('.edit-role-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('editRoleForm').action = this.dataset.url;
            document.getElementById('erName').value = this.dataset.name || '';
            document.getElementById('erRedirect').value = this.dataset.redirect || '';
            document.getElementById('erStatus').value = this.dataset.status || 'active';
            document.getElementById('erDesc').value = this.dataset.description || '';
            new bootstrap.Modal(document.getElementById('editRoleModal')).show();
        });
    });

    // Open New Role Module(Permission) - ALWAYS completely blank/unchecked
    document.getElementById('openNewRoleModuleBtn')?.addEventListener('click', function () {
        document.getElementById('rmModalTitle').textContent = 'Create New Role Module(Permission)';
        resetRoleModuleForm(true);
        new bootstrap.Modal(document.getElementById('roleModuleModal')).show();
    });

    // Edit existing Role Module(Permission)
    document.querySelectorAll('.edit-role-module-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.getElementById('rmModalTitle').textContent = 'Edit Role Module(Permission) - ' + (this.dataset.roleName || '');
            resetRoleModuleForm(true);

            document.getElementById('rmRoleId').value = this.dataset.roleId || '';
            const matrix = JSON.parse(this.dataset.matrix || '{}');
            const mods = matrix.modules || {};
            const subs = matrix.sub_permissions || {};

            Object.entries(mods).forEach(([modKey, lvl]) => {
                const modalLeaf = document.getElementById(`rm_mod_${modKey}`);
                if (modalLeaf) {
                    modalLeaf.checked = true;
                    if (modalLeaf.dataset.section) {
                        const secCb = document.getElementById(`rm_sec_${modalLeaf.dataset.section}`);
                        if (secCb) secCb.checked = true;
                        document.getElementById(`rm_children_${modalLeaf.dataset.section}`)?.classList.remove('d-none');
                    }
                    return;
                }

                const radio = document.querySelector(`input.rm-level-radio[name="modules[${modKey}]"][value="${lvl}"]`);
                if (radio) {
                    radio.checked = true;
                    const chk = document.getElementById(`rm_chk_${modKey}`);
                    if (chk) chk.checked = true;
                    if (radio.dataset.section) {
                        const secCb = document.getElementById(`rm_sec_${radio.dataset.section}`);
                        if (secCb) secCb.checked = true;
                        document.getElementById(`rm_children_${radio.dataset.section}`)?.classList.remove('d-none');
                    }
                }
            });

            rmSubSelections = subs && typeof subs === 'object' ? { ...subs } : {};
            syncRmSubHiddenInputs();
            new bootstrap.Modal(document.getElementById('roleModuleModal')).show();
        });
    });

    // Parent section checkbox toggles visibility of child rows (without pre-checking children unless desired)
    document.querySelectorAll('.rm-parent-cb').forEach(cb => {
        cb.addEventListener('change', function () {
            const wrap = document.getElementById(`rm_children_${this.dataset.section}`);
            if (wrap) {
                wrap.classList.toggle('d-none', !this.checked);
            }
            if (!this.checked) {
                wrap?.querySelectorAll('input[type="checkbox"]').forEach(c => { c.checked = false; });
                wrap?.querySelectorAll('input[type="radio"]').forEach(r => { r.checked = false; });
            }
        });
    });

    // Selecting Full / Write / Read radio checks its row checkbox
    document.querySelectorAll('.rm-level-radio').forEach(radio => {
        radio.addEventListener('change', function () {
            const chk = document.getElementById(`rm_chk_${this.dataset.modKey}`);
            if (chk) chk.checked = true;
        });
    });

    // Unchecking a child row checkbox clears its Full / Write / Read radios
    document.querySelectorAll('.rm-child-level-cb').forEach(cb => {
        cb.addEventListener('change', function () {
            const radios = document.querySelectorAll(`input.rm-level-radio[name="modules[${this.dataset.modKey}]"]`);
            if (!this.checked) {
                radios.forEach(r => { r.checked = false; });
            } else if (![...radios].some(r => r.checked)) {
                // Default to 'read' only when user explicitly ticks the row box directly
                const readRadio = document.querySelector(`input.rm-level-radio[name="modules[${this.dataset.modKey}]"][value="read"]`);
                if (readRadio) readRadio.checked = true;
            }
        });
    });

    document.getElementById('rmResetClearBtn')?.addEventListener('click', function () {
        resetRoleModuleForm(true);
    });

    const wireSearch = (inputId, tableId) => {
        const inp = document.getElementById(inputId);
        const rows = document.querySelectorAll(`#${tableId} tbody tr`);
        inp?.addEventListener('keyup', function (e) {
            if (e.key === 'Enter') return;
            const term = this.value.toLowerCase().trim();
            rows.forEach(row => {
                if (row.cells.length > 1) {
                    row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
                }
            });
        });
    };
    wireSearch('appUsersLiveSearch', 'appUsersTable');
    wireSearch('rolesLiveSearch', 'rolesTable');
    wireSearch('roleModulesLiveSearch', 'roleModulesTable');
});
</script>
@endpush
