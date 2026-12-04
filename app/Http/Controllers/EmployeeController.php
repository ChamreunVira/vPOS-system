<?php

namespace App\Http\Controllers;

use App\Enums\SoftDeleteStatus;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $employees = User::with('role')->paginate(10);
        $roles = Role::with('permissions')->get();
        $permissionsByModule = Permission::query()->get()->groupBy('module');

        return view('employees.index', compact('employees', 'roles', 'permissionsByModule'));
    }

    public function create(): View
    {
        return view('employees.form', ['employee' => null, 'roles' => Role::query()->pluck('name', 'id')->all()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate($this->rules());
        $status = $request->boolean('status')
            ? SoftDeleteStatus::Active->value
            : SoftDeleteStatus::Inactive->value;

        User::create([...$data, 'status' => $status]);

        return redirect()->route('employees.index')->with('success', 'Employee created.');
    }

    public function edit(User $employee): View
    {
        return view('employees.form', ['employee' => $employee, 'roles' => Role::query()->pluck('name', 'id')->all()]);
    }

    public function update(Request $request, User $employee): RedirectResponse
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        $data = $request->validate($this->rules($employee));

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $status = $request->boolean('status')
            ? SoftDeleteStatus::Active->value
            : SoftDeleteStatus::Inactive->value;

        if ($request->user()?->is($employee) && $status === SoftDeleteStatus::Inactive->value) {
            throw ValidationException::withMessages([
                'status' => 'You cannot deactivate your own account.',
            ]);
        }

        $employee->update([...$data, 'status' => $status]);

        return redirect()->route('employees.index')->with('success', 'Employee updated.');
    }

    public function updateStatus(Request $request, User $employee): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(SoftDeleteStatus::all())],
        ]);

        if ($request->user()?->is($employee) && $data['status'] === SoftDeleteStatus::Inactive->value) {
            throw ValidationException::withMessages([
                'employee' => 'You cannot deactivate your own account.',
            ]);
        }

        $employee->update($data);

        return back()->with('success', 'Employee status updated.');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($request->user()?->is($employee)) {
            throw ValidationException::withMessages([
                'employee' => 'You cannot deactivate your own account.',
            ]);
        }

        $employee->update(['status' => SoftDeleteStatus::Inactive->value]);

        return redirect()->route('employees.index')->with('success', 'Employee deactivated. Their sales history has been kept.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?User $employee = null): array
    {
        return [
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'lowercase', 'max:255', 'email', Rule::unique(User::class)->ignore($employee)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => [$employee === null ? 'required' : 'nullable', 'confirmed', Rules\Password::defaults()],
            'role_id' => ['required', 'exists:roles,id'],
            'status' => ['nullable', 'boolean'],
        ];
    }
}
