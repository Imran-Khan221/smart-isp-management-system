<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\EmployeeTask;
use App\Models\Pop;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isPopUser = $user?->isPopUser() ?? false;
        $activePop = $isPopUser ? $user->activePop() : null;
        $popId = $isPopUser ? ($activePop?->id ?? 0) : null;

        $activeTab = $request->string('tab')->toString() ?: 'list';

        $query = Employee::with(['user.role', 'pop']);
        if ($isPopUser) {
            $query->where('pop_id', $popId);
        }
        if ($search = $request->string('search')->trim()->toString()) {$query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('department', 'like', "%{$search}%");
            });
        }

        if ($activeTab === 'resignation' || $activeTab === 'rejoin') {$query->where('status', 'inactive');
        }

        $employees = $query->orderBy('employee_code')->paginate(15)->withQueryString();
        $allEmployees = Employee::with(['user.role', 'pop'])
            ->when($isPopUser, fn ($q) => $q->where('pop_id', $popId))
            ->orderBy('name')->get();
        $roles = Role::whereNotIn('name', $isPopUser ? ['customer', 'super_admin', 'admin', 'pop_user'] : ['customer'])->orderBy('id')->get();
        $pops = $isPopUser && $activePop ? collect([$activePop]) : Pop::orderBy('name')->get();

        $departments = Employee::when($isPopUser, fn ($q) => $q->where('pop_id', $popId))
            ->select('department', DB::raw('count(*) as total_staff'), DB::raw('sum(salary) as total_salary'))
            ->groupBy('department')
            ->get();

        $positions = Employee::when($isPopUser, fn ($q) => $q->where('pop_id', $popId))
            ->select('designation', 'department', DB::raw('count(*) as total_staff'))
            ->groupBy('designation', 'department')
            ->get();

        $leaves = EmployeeLeave::with(['employee', 'approver'])
            ->when($isPopUser, fn ($q) => $q->whereHas('employee', fn ($eq) => $eq->where('pop_id', $popId)))
            ->latest()->get();

        return view('employees.index', compact(
            'activeTab',
            'employees',
            'allEmployees',
            'roles',
            'pops',
            'departments',
            'positions',
            'leaves'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data =$request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:80', 'unique:users,username'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'role_id' => ['required', 'exists:roles,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'department' => ['required', 'string', 'max:80'],
            'designation' => ['required', 'string', 'max:100'],
            'salary' => ['required', 'numeric', 'min:0'],
            'joining_date' => ['nullable', 'date'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $role = Role::findOrFail($data['role_id']);
        if ($role->name === 'customer' || ($role->name === 'super_admin' && ! $request->user()->hasRole('super_admin'))) {
            abort(403, 'You cannot assign that role.');
        }
        if ($request->user()?->isPopUser()) {
            if (in_array($role->name, ['admin', 'super_admin', 'pop_user'], true)) {
                abort(403, 'POP users cannot assign administrative roles.');
            }
            $data['pop_id'] = $request->user()->activePop()?->id;
        }

        DB::transaction(function () use ($data) {$user = User::create([
                'role_id' => $data['role_id'],
                'name' => $data['name'],
                'username' => $data['username'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'status' => 'active',
                'password' => Hash::make($data['password']),
            ]);

            $num = (Employee::max('id') ?? 0) + 1;
            while (Employee::where('employee_code', 'EMP-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT))->exists()) {$num++;
            }
            $code = 'EMP-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT);$emp = Employee::create([
                'user_id' => $user->id,
                'pop_id' => $data['pop_id'] ?? null,
                'employee_code' => $code,
                'name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'],
                'department' => $data['department'],
                'designation' => $data['designation'],
                'salary' => $data['salary'],
                'joining_date' => $data['joining_date'] ?? now()->toDateString(),
                'status' => 'active',
            ]);

            ActivityLogger::log('employee.created', "Added employee {$emp->employee_code} ({$emp->name})", $emp);
        });

        return redirect()->route('employees.index')->with('success', 'Employee account created successfully.');
    }

    public function edit(Employee $employee): View
    {
        $employee->load('user.role');
        $roles = Role::where('name', '!=', 'customer')->orderBy('id')->get();$pops = Pop::orderBy('name')->get();

        return view('employees.edit', compact('employee', 'roles', 'pops'));
    }

    public function update(Request $request, Employee$employee): RedirectResponse
    {
        // Quick status toggle for Resignation or Rejoin actions
        if ($request->has('quick_status')) {
            $newStatus =$request->string('quick_status')->toString();
            if (in_array($newStatus, ['active', 'inactive', 'on_leave'])) {
                $employee->update(['status' =>$newStatus]);
                $employee->user?->update(['status' =>$newStatus === 'inactive' ? 'inactive' : 'active']);
                ActivityLogger::log('employee.status_changed', "Changed employee {$employee->employee_code} status to {$newStatus}", $employee);

                return back()->with('success', "Employee {$employee->name} status updated to ".strtoupper($newStatus).'.');
            }
        }

        $data =$request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->user_id)],
            'role_id' => ['required', 'exists:roles,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'department' => ['required', 'string', 'max:80'],
            'designation' => ['required', 'string', 'max:100'],
            'salary' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'on_leave', 'inactive'])],
        ]);

        $role = Role::findOrFail($data['role_id']);
        if ($role->name === 'super_admin' && !$request->user()->hasRole('super_admin')) {
            abort(403, 'Only Super Admin can assign Super Admin role.');
        }

        $employee->update([
            'pop_id' => $data['pop_id'] ?? null,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'department' => $data['department'],
            'designation' => $data['designation'],
            'salary' => $data['salary'],
            'status' => $data['status'],
        ]);

        $employee->user->update([
            'role_id' => $data['role_id'],
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'status' => $data['status'] === 'inactive' ? 'inactive' : 'active',
        ]);

        ActivityLogger::log('employee.updated', "Updated employee {$employee->employee_code}", $employee);

        return redirect()->route('employees.index')->with('success', "Employee {$employee->name} updated.");
    }

    public function leaves(Request $request): View
    {
        $activeTab =$request->string('tab')->toString() ?: 'attendance';

        if (in_array($activeTab, ['resign-rule', 'resignation', 'rejoin'])) {
            return $this->index($request);
        }

        $leaves = EmployeeLeave::with(['employee', 'approver'])->latest()->paginate(15);$employees = Employee::where('status', 'active')->orderBy('name')->get();

        return view('employees.leaves', compact('leaves', 'employees'));
    }

    public function storeLeave(Request $request): RedirectResponse
    {
        $data = $request->validate([ 'employee_id' => ['required', 'exists:employees,id'], 'leave_type' => ['required', Rule::in(['casual', 'sick', 'annual', 'emergency'])], 'start_date' => ['required', 'date'], 'end_date' => ['required', 'date', 'after_or_equal:start_date'], 'reason' => ['required', 'string', 'max:500'], ]);$days = Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
        EmployeeLeave::create(array_merge($data, ['days' =>$days, 'status' => 'pending']));

        return back()->with('success', 'Leave request submitted.');
    }

    public function updateLeaveStatus(Request $request, EmployeeLeave$leave): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'rejected'])]]);$leave->update(['status' => $data['status'], 'approved_by' =>$request->user()->id]);
        ActivityLogger::log('leave.'.$data['status'], "Marked leave #{$leave->id} as {$data['status']}", $leave);

        return back()->with('success', "Leave request {$data['status']}.");
    }

    public function tasks(Request $request): View
    {
        $user =$request->user();
        $canManageAll =$user->hasPermission('employees.manage');

        $tasksQuery = EmployeeTask::with(['employee', 'client', 'assigner'])->latest();
        if (! $canManageAll) {
            $employeeId =$user->employee?->id ?? 0;
            $tasksQuery->where('employee_id',$employeeId);
        }

        $tasks =$tasksQuery->paginate(15);
        $employees = Employee::where('status', 'active')->orderBy('name')->get();$clients = Client::where('status', '!=', 'left')->orderBy('name')->get();

        return view('employees.tasks', compact('tasks', 'employees', 'clients', 'canManageAll'));
    }

    public function storeTask(Request $request): RedirectResponse
    {
        $data =$request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'due_date' => ['nullable', 'date'],
        ]);

        EmployeeTask::create(array_merge($data, [
            'assigned_by' => $request->user()->id,
            'status' => 'pending',
        ]));

        return back()->with('success', 'Field/technical task assigned.');
    }

    public function updateTaskStatus(Request $request, EmployeeTask$task): RedirectResponse
    {
        $user =$request->user();
        if (! $user->hasPermission('employees.manage') && $task->employee_id !==$user->employee?->id) {
            abort(403, 'You can only update technical tasks assigned to you.');
        }

        $data =$request->validate(['status' => ['required', Rule::in(['pending', 'in_progress', 'completed'])]]);
        $task->update(['status' =>$data['status']]);
        ActivityLogger::log('task.status_updated', "Updated task #{$task->id} ({$task->title}) to {$data['status']}", $task);

        return back()->with('success', 'Task status updated.');
    }
}
