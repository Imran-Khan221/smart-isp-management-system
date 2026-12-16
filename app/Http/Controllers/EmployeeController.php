<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\EmployeeTask;
use App\Models\Pop;
use App\Models\Role;
use App\Models\Setting;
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

        $loadCfg = static function (string $key, array $fallback): array {
            $row = Setting::where('key', $key)->first();
            $parsed = $row && $row->value ? json_decode($row->value, true) : null;

            return is_array($parsed) && count($parsed) > 0 ? $parsed : $fallback;
        };

        $districts = $loadCfg('config_list_district', [
            ['name' => 'DHAKA'], ['name' => 'GAZIPUR'], ['name' => 'NARAYANGANJ'], ['name' => 'MAGURA'], ['name' => 'CHATTOGRAM'],
        ]);
        $upazilas = $loadCfg('config_list_upazila', [
            ['name' => 'Mirpur'], ['name' => 'Uttara'], ['name' => 'Savar'], ['name' => 'Dhanmondi'], ['name' => 'Mohammadpur'],
        ]);
        $departmentOptions = $loadCfg('config_list_department', [
            ['name' => 'Network Operations'], ['name' => 'Support'], ['name' => 'Billing & Accounts'], ['name' => 'Customer Care'], ['name' => 'HR & Admin'], ['name' => 'Sales & Marketing'],
        ]);
        $designationOptions = $loadCfg('config_list_designation', [
            ['name' => 'Support Engineer'], ['name' => 'Network Engineer'], ['name' => 'Technician'], ['name' => 'Billing Officer'], ['name' => 'Customer Executive'], ['name' => 'NOC Operator'], ['name' => 'Manager'],
        ]);
        $deviceOptions = $loadCfg('config_list_device', [
            ['name' => 'ZKTeco Main'], ['name' => 'Hikvision Biometric'], ['name' => 'Manual Punch'],
        ]);

        return view('employees.index', compact(
            'activeTab',
            'employees',
            'allEmployees',
            'roles',
            'pops',
            'departments',
            'positions',
            'leaves',
            'districts',
            'upazilas',
            'departmentOptions',
            'designationOptions',
            'deviceOptions'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:30'],
            'office_phone' => ['nullable', 'string', 'max:30'],
            'guardian_phone' => ['nullable', 'string', 'max:30'],
            'marital_status' => ['nullable', 'string', 'max:30'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'facebook_link' => ['nullable', 'string', 'max:255'],
            'reference' => ['nullable', 'string', 'max:150'],
            'district' => ['nullable', 'string', 'max:80'],
            'upazila' => ['nullable', 'string', 'max:80'],
            'working_experience' => ['nullable', 'string', 'max:1000'],
            'present_address' => ['nullable', 'string', 'max:1000'],
            'permanent_address' => ['nullable', 'string', 'max:1000'],
            'attendance_device' => ['nullable', 'string', 'max:80'],
            'punch_card_id' => ['nullable', 'string', 'max:80'],
            'in_time' => ['nullable', 'string', 'max:20'],
            'out_time' => ['nullable', 'string', 'max:20'],
            'last_degree' => ['nullable', 'string', 'max:120'],
            'institution_board' => ['nullable', 'string', 'max:150'],
            'passing_year' => ['nullable', 'string', 'max:20'],
            'joining_date' => ['nullable', 'date'],
            'department' => ['nullable', 'string', 'max:80'],
            'designation' => ['required', 'string', 'max:100'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($request->user()?->isPopUser()) {
            $data['pop_id'] = $request->user()->activePop()?->id;
        }

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('employees', 'public');
        }

        DB::transaction(function () use ($data, $imagePath) {
            $num = (Employee::max('id') ?? 0) + 1;
            while (Employee::where('employee_code', 'EMP-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT))->exists()) {
                $num++;
            }
            $code = 'EMP-'.str_pad((string) $num, 3, '0', STR_PAD_LEFT);

            $emp = Employee::create([
                'user_id' => null,
                'pop_id' => $data['pop_id'] ?? null,
                'employee_code' => $code,
                'name' => $data['name'],
                'date_of_birth' => $data['date_of_birth'] ?? null,
                'gender' => $data['gender'] ?? null,
                'phone' => $data['phone'],
                'office_phone' => $data['office_phone'] ?? null,
                'guardian_phone' => $data['guardian_phone'] ?? null,
                'marital_status' => $data['marital_status'] ?? null,
                'nid_number' => $data['nid_number'] ?? null,
                'email' => $data['email'] ?? null,
                'facebook_link' => $data['facebook_link'] ?? null,
                'reference' => $data['reference'] ?? null,
                'district' => $data['district'] ?? null,
                'upazila' => $data['upazila'] ?? null,
                'working_experience' => $data['working_experience'] ?? null,
                'address' => $data['present_address'] ?? null,
                'present_address' => $data['present_address'] ?? null,
                'permanent_address' => $data['permanent_address'] ?? null,
                'attendance_device' => $data['attendance_device'] ?? null,
                'punch_card_id' => $data['punch_card_id'] ?? null,
                'in_time' => $data['in_time'] ?? null,
                'out_time' => $data['out_time'] ?? null,
                'last_degree' => $data['last_degree'] ?? null,
                'institution_board' => $data['institution_board'] ?? null,
                'passing_year' => $data['passing_year'] ?? null,
                'joining_date' => $data['joining_date'] ?? now()->toDateString(),
                'department' => $data['department'] ?: 'General',
                'designation' => $data['designation'],
                'salary' => $data['salary'] ?? 0,
                'image_path' => $imagePath,
                'status' => 'active',
            ]);

            ActivityLogger::log('employee.created', "Added employee {$emp->employee_code} ({$emp->name})", $emp);
        });

        return redirect()->route('employees.index')->with('success', 'Employee added successfully. You can now assign an Application User & Role from System > App Users.');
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

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($employee->user_id)],
            'role_id' => ['nullable', 'exists:roles,id'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'department' => ['required', 'string', 'max:80'],
            'designation' => ['required', 'string', 'max:100'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['active', 'on_leave', 'inactive'])],
        ]);

        if (! empty($data['role_id'])) {
            $role = Role::findOrFail($data['role_id']);
            if ($role->name === 'super_admin' && ! $request->user()->hasRole('super_admin')) {
                abort(403, 'Only Super Admin can assign Super Admin role.');
            }
        }

        $employee->update([
            'pop_id' => $data['pop_id'] ?? null,
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? $employee->email,
            'department' => $data['department'],
            'designation' => $data['designation'],
            'salary' => $data['salary'] ?? $employee->salary,
            'status' => $data['status'],
        ]);

        if ($employee->user) {
            $userUpdates = [
                'name' => $data['name'],
                'phone' => $data['phone'],
                'status' => $data['status'] === 'inactive' ? 'inactive' : 'active',
            ];
            if (! empty($data['role_id'])) {
                $userUpdates['role_id'] = $data['role_id'];
            }
            if (! empty($data['email'])) {
                $userUpdates['email'] = $data['email'];
            }
            $employee->user->update($userUpdates);
        }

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
