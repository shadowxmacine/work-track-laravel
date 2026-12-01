<?php

namespace App\Http\Controllers;

use App\Http\Requests\Activity\CompleteActivityRequest;
use App\Http\Requests\Activity\StoreActivityRequest;
use App\Http\Requests\Activity\UpdateActivityRequest;
use App\Models\Activity;
use App\Services\ActivityService;
use App\Services\RecapService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(
        private readonly ActivityService $activities,
        private readonly RecapService $recaps,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $month = $request->string('month')->toString() ?: null;

        $records = $user->activities()
            ->with('task')
            ->forMonth($month, 'logged_date')
            ->latest('logged_date')
            ->latest('id')
            ->get();

        return view('activity.index', [
            'employee' => $user,
            'groupedActivities' => $this->recaps->groupByMonth($records, 'logged_date'),
            'selectedMonth' => $month,
            'isAdminView' => false,
        ]);
    }

    public function create(Request $request): View
    {
        $tasks = $request->user()->tasks()->latest()->get();

        return view('activity.create', [
            'tasks' => $tasks,
            'selectedTaskId' => $request->integer('task_id') ?: null,
        ]);
    }

    public function store(StoreActivityRequest $request): RedirectResponse
    {
        $this->activities->createProgress($request->user(), $request->validated());

        return to_route('activity.index')->with('success', 'Progres aktivitas hari ini berhasil dicatat.');
    }

    public function update(UpdateActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->activities->editWithReason($activity, $request->validated());

        return back()->with('success', 'Aktivitas berhasil diperbarui beserta alasan perubahan.');
    }

    public function complete(CompleteActivityRequest $request, Activity $activity): RedirectResponse
    {
        $this->activities->markCompleted(
            $activity,
            $request->validated(),
            $request->file('proof_file')
        );

        return back()->with('success', 'Aktivitas ditandai selesai dengan bukti penyelesaian.');
    }
}
