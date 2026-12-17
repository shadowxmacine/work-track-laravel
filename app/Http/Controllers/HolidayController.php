<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HolidayController extends Controller
{
    public function __construct(private readonly AuditService $audit) {}

    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: now()->year;

        $holidays = Holiday::query()
            ->whereYear('holiday_date', $year)
            ->orderBy('holiday_date')
            ->paginate(20)
            ->withQueryString();

        return view('holidays.index', [
            'holidays' => $holidays,
            'selectedYear' => $year,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'holiday_date' => ['required', 'date', Rule::unique('holidays', 'holiday_date')],
            'name' => ['required', 'string', 'max:150'],
            'is_national' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'holiday_date.unique' => 'Tanggal libur ini sudah terdaftar.',
        ]);

        $holiday = Holiday::create([
            'holiday_date' => $validated['holiday_date'],
            'name' => $validated['name'],
            'is_national' => $request->boolean('is_national', true),
            'description' => $validated['description'] ?? null,
        ]);

        $this->audit->log(
            $request->user(),
            'holiday.created',
            $holiday,
            "Menambahkan hari libur '{$holiday->name}' ({$holiday->holiday_date->format('d M Y')})."
        );

        return back()->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function destroy(Request $request, Holiday $holiday): RedirectResponse
    {
        $desc = "Menghapus hari libur '{$holiday->name}' ({$holiday->holiday_date->format('d M Y')}).";
        $holiday->delete();

        $this->audit->log($request->user(), 'holiday.deleted', null, $desc);

        return back()->with('success', 'Hari libur berhasil dihapus.');
    }
}
