<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->toString() ?: null;

        $employees = User::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->employees())
            ->search($search)
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('admin.employees.index', [
            'employees' => $employees,
            'search' => $search,
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        User::create($data);

        return back()->with('success', 'Akun beserta jabatan dan foto berhasil ditambahkan.');
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        $data = collect($request->validated())
            ->reject(fn ($value, $key) => $key === 'password' && blank($value))
            ->except('avatar')
            ->all();

        if ($request->hasFile('avatar')) {
            if ($employee->avatar) {
                Storage::disk('public')->delete($employee->avatar);
            }
            $data['avatar'] = $request->file('avatar')->store('avatars', 'public');
        }

        $employee->update($data);

        return back()->with('success', 'Data akun, jabatan, dan foto berhasil diperbarui.');
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        abort_if($request->user()->id === $employee->id, 422, 'Tidak dapat menghapus akun sendiri.');

        if ($employee->avatar) {
            Storage::disk('public')->delete($employee->avatar);
        }

        $employee->delete();

        return back()->with('success', 'Akun berhasil dihapus.');
    }
}
