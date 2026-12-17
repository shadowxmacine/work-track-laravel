<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmploymentType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Models\Division;
use App\Models\JobPosition;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $viewer = $request->user();
        $isEmployeeManager = $viewer->isEmployeeManager();
        $search = $request->string('q')->toString() ?: null;
        $roleFilter = $request->string('role')->toString() ?: null;
        $divisionId = $request->integer('division_id') ?: null;
        $positionId = $request->integer('job_position_id') ?: null;

        $filteredPositions = JobPosition::with('division')
            ->when($divisionId, fn ($q) => $q->where('division_id', $divisionId))
            ->when($roleFilter, fn ($q) => $q->where('role', $roleFilter))
            ->orderBy('career_level')
            ->orderBy('name')
            ->get();

        if ($positionId && ! $filteredPositions->contains('id', $positionId)) {
            $positionId = null;
        }

        $employees = User::managedBy($viewer)
            ->with(['division', 'jobPosition'])
            ->when($isEmployeeManager && $roleFilter, fn ($q) => $q->where('role', $roleFilter))
            ->when($isEmployeeManager && $divisionId, fn ($q) => $q->where('division_id', $divisionId))
            ->when($isEmployeeManager && $positionId, fn ($q) => $q->where('job_position_id', $positionId))
            ->search($search)
            ->orderBy('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.employees.index', [
            'employees' => $employees,
            'divisions' => Division::orderBy('name')->get(),
            'jobPositions' => JobPosition::with('division')->orderBy('career_level')->orderBy('name')->get(),
            'filterJobPositions' => $filteredPositions,
            'manageableRoles' => $isEmployeeManager ? UserRole::optionsManageableBy($viewer->role) : [],
            'expiringContracts' => ($viewer->isBoss() || $viewer->isHrd() || $viewer->isGeneralManager())
                ? User::with(['division', 'jobPosition'])->expiringContracts(30)->get()
                : collect(),
            'search' => $search,
            'selectedRole' => $roleFilter,
            'selectedDivisionId' => $divisionId,
            'selectedPositionId' => $positionId,
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $created = User::create($this->preparePayload($request->validated(), $request));

        $this->notifications->notify(
            $created,
            'hr',
            'Selamat Bergabung di Workspace',
            "Akun Anda ({$created->display_job} • {$created->division_name}) telah diaktifkan oleh {$request->user()->name}.",
            route('profile.edit')
        );

        $this->audit->log(
            $request->user(),
            'employee.created',
            $created,
            "Merekrut / membuat akun {$created->name} ({$created->role->label()} • {$created->division_name})."
        );

        return back()->with('success', 'Karyawan / akun baru beserta profil, bidang, dan jabatan berhasil ditambahkan.');
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        abort_unless($request->user()->role->canManageRole($employee->role), 403);

        $employee->update($this->preparePayload($request->validated(), $request, $employee));

        $this->audit->log(
            $request->user(),
            'employee.updated',
            $employee,
            "Memperbarui profil / jabatan {$employee->name} ({$employee->role->label()} • {$employee->division_name})."
        );

        return back()->with('success', 'Data profil, bidang, dan jabatan berhasil diperbarui.');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        abort_if($request->user()->id === $employee->id, 422, 'Tidak dapat menghapus akun sendiri.');
        abort_unless($request->user()->role->canManageRole($employee->role), 403);

        if ($employee->avatar) {
            Storage::disk('public')->delete($employee->avatar);
        }

        $desc = "Memberhentikan / menghapus akun {$employee->name} ({$employee->role->label()} • {$employee->division_name}).";
        $employeeId = $employee->id;
        $employee->delete();

        $this->audit->log(
            $request->user(),
            'employee.deleted',
            null,
            $desc,
            ['deleted_user_id' => $employeeId]
        );

        return back()->with('success', 'Data staf / akun berhasil dihapus (diberhentikan).');
    }

    private function preparePayload(array $validated, Request $request, ?User $existing = null): array
    {
        $data = collect($validated)
            ->reject(fn ($value, $key) => $key === 'password' && blank($value))
            ->except('avatar')
            ->all();

        $position = JobPosition::findOrFail($data['job_position_id']);
        $data['division_id'] = $position->division_id;
        $data['job_position_id'] = $position->id;
        $data['job_title'] = $position->name;
        $data['gender'] = $data['gender'] ?? $existing?->gender ?? 'L';
        $data['employment_type'] = $data['employment_type'] ?? $existing?->employment_type?->value ?? (
            $position->role === UserRole::Intern ? EmploymentType::Intern->value : EmploymentType::Permanent->value
        );
        $data['annual_leave_quota'] = $data['annual_leave_quota'] ?? $existing?->annual_leave_quota ?? 12;

        if (! $existing && blank($data['employee_code'] ?? null)) {
            $nextNumber = ((int) User::max('id')) + 1;
            $data['employee_code'] = 'EMP-'.str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
        }

        if ($request->hasFile('avatar')) {
            if ($existing?->avatar) {
                Storage::disk('public')->delete($existing->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        return $data;
    }
}
