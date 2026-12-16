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

        <button type="button" class="btn-pill-navy" data-bs-toggle="modal" data-bs-target="#newAppUserModal">
            <i class="bi bi-plus-circle-fill text-info"></i> New User
        </button>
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
                            } elseif ($u->isPopUser()) {
                                $popObj = $u->activePop();
                                $moduleLabels = $popObj?->full_permission
                                    ? 'Full POP Permission'
                                    : (implode(', ', $popObj?->pop_menus ?? ['POP Scoped Access']) ?: 'POP Scoped Access');
                            } elseif ($hasCustom) {
                                $permNames = \App\Models\Permission::whereIn('key', $u->custom_modules)->pluck('module')->unique()->implode(', ');
                                $moduleLabels = $permNames ?: implode(', ', $u->custom_modules);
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
                                @if(!$isSuperAdmin && $u->id !== auth()->id())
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
        {{-- Tab 2: User Roles (Groups) --}}
        <div class="row g-4">
            <div class="col-md-4">
                <div class="border rounded p-3 bg-light-subtle small">
                    <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-1"></i>Create New Role / Group</h6>
                    <form action="{{ route('system.roles.store') }}" method="POST">
                        @csrf
                        <div class="mb-2">
                            <label class="au-filter-lbl">ROLE / GROUP NAME <span class="text-danger">*</span></label>
                            <input type="text" name="display_name" class="form-control form-control-sm" placeholder="e.g. Support and Bill" required>
                        </div>
                        <div class="mb-3">
                            <label class="au-filter-lbl">DESCRIPTION</label>
                            <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Scope of this group"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">Save Role</button>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover table-app-users mb-0">
                        <thead>
                            <tr><th>Sr.No.</th><th>Role Name</th><th>Key</th><th>Description</th><th>Users</th><th>Assigned Permissions</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            @foreach($roles as $rIdx => $role)
                                <tr>
                                    <td>{{ $rIdx + 1 }}</td>
                                    <td class="fw-bold">{{ $role->display_name }}</td>
                                    <td><code>{{ $role->name }}</code></td>
                                    <td style="white-space: normal;">{{ $role->description ?: '-' }}</td>
                                    <td><span class="badge bg-info text-dark">{{ $role->users_count }}</span></td>
                                    <td>
                                        @if($role->name === 'super_admin')
                                            <span class="badge bg-primary">All Modules</span>
                                        @elseif($role->name === 'customer')
                                            <span class="badge bg-secondary">Portal Only</span>
                                        @else
                                            <span class="badge bg-success-subtle text-success-emphasis">{{ $role->permissions->count() }} permissions</span>
                                        @endif
                                    </td>
                                    <td class="text-nowrap">
                                        <a href="{{ route('system.appUsers', ['tab' => 'permissions']) }}" class="btn btn-link p-0 text-primary me-2" title="Configure Permissions">
                                            <i class="bi bi-key-fill"></i>
                                        </a>
                                        @if(!in_array($role->name, ['super_admin', 'admin', 'customer', 'pop_user'], true))
                                            <form action="{{ route('system.roles.destroy', $role) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete role {{ $role->display_name }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-link p-0 text-danger" title="Delete Role"><i class="bi bi-trash-fill"></i></button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    @elseif($activeTab === 'permissions')
        {{-- Tab 3: Role Modules (Permissions across ALL app modules) --}}
        <div class="alert alert-info py-2 small mb-3">
            <i class="bi bi-shield-check me-1"></i>
            Select which application modules &amp; actions each <strong>Role/Group</strong> can see and access. Users assigned to a Role immediately see only those sidebar menus and routes.
        </div>
        <div class="row g-4">
            @foreach($roles as $role)
                <div class="col-lg-6">
                    <div class="border rounded h-100 bg-white shadow-sm">
                        <div class="px-3 py-2 border-bottom bg-light d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="fw-bold mb-0">{{ $role->display_name }} <span class="badge bg-white text-dark border ms-1">{{ $role->users_count }} users</span></h6>
                                <div class="text-muted" style="font-size: 11px;">{{ $role->description }}</div>
                            </div>
                            <span class="badge bg-primary-subtle text-primary">{{ $role->name }}</span>
                        </div>
                        <form action="{{ route('system.roles.permissions', $role) }}" method="POST" class="p-3 small">
                            @csrf @method('PUT')
                            @if($role->name === 'super_admin')
                                <div class="alert alert-info py-2 small mb-0">Super Admin automatically holds access to all app parts and routes.</div>
                            @elseif($role->name === 'customer')
                                <div class="alert alert-secondary py-2 small mb-0">Customer role is isolated to Customer Portal (manage visible items under the <strong>Client Portal Menus</strong> tab).</div>
                            @else
                                <div class="row g-2 mb-3">
                                    @foreach($permissionsByModule as $module => $perms)
                                        <div class="col-md-6">
                                            <div class="p-2 border rounded bg-light h-100">
                                                <div class="fw-bold text-uppercase text-primary mb-1" style="font-size: 10.5px;">{{ $module }}</div>
                                                @foreach($perms as $perm)
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $perm->id }}"
                                                               id="au_r{{ $role->id }}_p{{ $perm->id }}" @checked($role->permissions->contains('id', $perm->id))>
                                                        <label class="form-check-label" for="au_r{{ $role->id }}_p{{ $perm->id }}">{{ $perm->display_name }}</label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <button type="submit" class="btn btn-navy btn-sm">Update {{ $role->display_name }} Modules</button>
                            @endif
                        </form>
                    </div>
                </div>
            @endforeach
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

{{-- Create New App User Modal --}}
<div class="modal fade" id="newAppUserModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="{{ route('system.appUsers.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header text-white" style="background-color: #16324f;">
                <h5 class="modal-title fw-bold">Create Application User</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4 small">
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="au-filter-lbl">FULL NAME <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label class="au-filter-lbl">USER NAME <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">EMAIL</label>
                        <input type="email" name="email" class="form-control form-control-sm" placeholder="Optional auto email">
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">PHONE</label>
                        <input type="text" name="phone" class="form-control form-control-sm" placeholder="017XXXXXXXX">
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">PASSWORD <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" minlength="6" required>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">USER ROLE / GROUP <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select form-select-sm" required>
                            @foreach($staffRoles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">LINK EMPLOYEE (OPTIONAL)</label>
                        <select name="employee_id" class="form-select form-select-sm">
                            <option value="">None</option>
                            @foreach($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="au-filter-lbl">STATUS</label>
                        <select name="status" class="form-select form-select-sm">
                            <option value="active" selected>Active</option>
                            <option value="inactive">InActive</option>
                        </select>
                    </div>
                </div>

                <div class="border-top pt-3">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="override_modules" value="1" id="nuOverrideCheck" onchange="document.getElementById('nuCustomModsBox').classList.toggle('d-none', !this.checked)">
                        <label class="form-check-label fw-bold text-primary" for="nuOverrideCheck">
                            Override Role Modules for this specific user (leave unchecked to inherit Role permissions)
                        </label>
                    </div>
                    <div id="nuCustomModsBox" class="row g-2 d-none">
                        @foreach($permissionsByModule as $module => $perms)
                            <div class="col-md-4">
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
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm border" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary btn-sm px-4">Create User</button>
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
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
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

    const searchInput = document.getElementById('appUsersLiveSearch');
    const rows = document.querySelectorAll('#appUsersTable tbody tr');
    searchInput?.addEventListener('keyup', function (e) {
        if (e.key === 'Enter') return;
        const term = this.value.toLowerCase().trim();
        rows.forEach(row => {
            if (row.cells.length > 1) {
                row.style.display = row.textContent.toLowerCase().includes(term) ? '' : 'none';
            }
        });
    });
});
</script>
@endpush
