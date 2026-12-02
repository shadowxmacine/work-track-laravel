<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Http\Requests\Boss\StoreDivisionRequest;
use App\Http\Requests\Boss\StoreJobPositionRequest;
use App\Models\Division;
use App\Models\JobPosition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DivisionPositionController extends Controller
{
    public function index(Request $request): View
    {
        $divisionId = $request->integer('division_id') ?: null;

        $divisions = Division::orderBy('name')->get();

        $positions = JobPosition::with('division')
            ->withCount('users')
            ->when($divisionId, fn ($q) => $q->where('division_id', $divisionId))
            ->orderBy('division_id')
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('boss.positions.index', [
            'divisions' => $divisions,
            'positions' => $positions,
            'selectedDivisionId' => $divisionId,
        ]);
    }

    public function storeDivision(StoreDivisionRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Division::create([
            'name' => $data['name'],
            'slug' => Str::slug($data['name']),
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Bidang / divisi baru berhasil ditambahkan.');
    }

    public function storePosition(StoreJobPositionRequest $request): RedirectResponse
    {
        JobPosition::create($request->validated());

        return back()->with('success', 'Jabatan baru berhasil ditambahkan pada bidang terkait.');
    }

    public function destroyPosition(JobPosition $position): RedirectResponse
    {
        if ($position->users()->exists()) {
            return back()->withErrors(['position' => 'Jabatan tidak dapat dihapus karena masih digunakan oleh akun aktif.']);
        }

        $position->delete();

        return back()->with('success', 'Jabatan berhasil dihapus.');
    }
}
