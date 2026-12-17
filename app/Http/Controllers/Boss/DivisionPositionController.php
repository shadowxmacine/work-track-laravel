<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Http\Requests\Boss\StoreDivisionRequest;
use App\Http\Requests\Boss\StoreJobPositionRequest;
use App\Models\Division;
use App\Models\JobPosition;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DivisionPositionController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $divisionId = $request->integer('division_id') ?: null;
        $roleFilter = $request->string('role')->toString() ?: null;

        $allDivisions = Division::orderBy('name')->get();

        $divisions = Division::with([
            'jobPositions' => fn ($q) => $q
                ->withCount('users')
                ->when($roleFilter, fn ($sub) => $sub->where('role', $roleFilter))
                ->orderBy('career_level')
                ->orderBy('name'),
        ])
            ->when($divisionId, fn ($q) => $q->where('id', $divisionId))
            ->orderBy('name')
            ->get();

        $totalPositions = $divisions->sum(fn (Division $div) => $div->jobPositions->count());

        return view('boss.positions.index', [
            'allDivisions' => $allDivisions,
            'divisions' => $divisions,
            'selectedDivisionId' => $divisionId,
            'selectedRole' => $roleFilter,
            'totalPositions' => $totalPositions,
        ]);
    }

    public function storeDivision(StoreDivisionRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $baseSlug = Str::slug($data['name']) ?: 'divisi';
        $slug = $baseSlug;
        $suffix = 2;

        while (Division::where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$suffix}";
            $suffix++;
        }

        $division = Division::create([
            'name' => $data['name'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'scope' => $data['scope'] ?? 'operational',
        ]);

        $this->audit->log($request->user(), 'division.created', $division, "Menambahkan bidang divisi '{$division->name}'.");

        return back()->with('success', 'Bidang / divisi baru berhasil ditambahkan.');
    }

    public function storePosition(StoreJobPositionRequest $request): RedirectResponse
    {
        $position = JobPosition::create($request->validated());

        $this->audit->log($request->user(), 'position.created', $position, "Menambahkan jabatan '{$position->name}' ({$position->role->label()}).");

        return back()->with('success', 'Jabatan baru berhasil ditambahkan pada bidang terkait.');
    }

    public function destroyPosition(Request $request, JobPosition $position): RedirectResponse
    {
        if ($position->users()->exists()) {
            return back()->withErrors(['position' => 'Jabatan tidak dapat dihapus karena masih digunakan oleh akun aktif.']);
        }

        $desc = "Menghapus jabatan '{$position->name}'.";
        $position->delete();

        $this->audit->log($request->user(), 'position.deleted', null, $desc);

        return back()->with('success', 'Jabatan berhasil dihapus.');
    }
}
