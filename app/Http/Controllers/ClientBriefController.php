<?php

namespace App\Http\Controllers;

use App\Enums\ActivityStatus;
use App\Enums\ClientBriefStatus;
use App\Enums\TaskPriority;
use App\Enums\UserRole;
use App\Models\BriefComment;
use App\Models\ClientBrief;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ClientBriefController extends Controller
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $viewMode = $request->string('view')->toString() === 'kanban' ? 'kanban' : 'table';

        $briefs = ClientBrief::with(['creator.division', 'gm', 'division', 'manager', 'supervisor', 'task.user', 'tasks.user', 'comments.user'])
            ->when(! $user->isBoss() && ! $user->role->isMultiDivisionLeader(), function ($query) use ($user): void {
                if ($user->isMarketing()) {
                    $query->where(fn ($q) => $q
                        ->whereHas('creator', fn ($sub) => $sub->where('division_id', $user->division_id))
                        ->orWhere('division_id', $user->division_id));
                } elseif ($user->role === UserRole::Manager) {
                    $query->where(fn ($q) => $q
                        ->where('manager_id', $user->id)
                        ->orWhere('division_id', $user->division_id));
                } elseif ($user->role === UserRole::Supervisor) {
                    $query->where(fn ($q) => $q
                        ->where('supervisor_id', $user->id)
                        ->orWhere('division_id', $user->division_id));
                } else {
                    $query->whereHas('tasks', fn ($q) => $q->where('user_id', $user->id));
                }
            })
            ->latest()
            ->get();

        $managers = $user->isGeneralManager()
            ? User::with('division')
                ->where('role', UserRole::Manager)
                ->orderBy('division_id')
                ->orderBy('name')
                ->get()
            : collect();

        $supervisors = $user->role === UserRole::Manager
            ? User::where('role', UserRole::Supervisor)
                ->where('division_id', $user->division_id)
                ->orderBy('name')
                ->get()
            : collect();

        $staffMembers = $user->role === UserRole::Supervisor
            ? User::whereIn('role', [UserRole::Employee->value, UserRole::Intern->value])
                ->where('division_id', $user->division_id)
                ->orderBy('name')
                ->get()
            : collect();

        return view('briefs.index', [
            'briefs' => $briefs,
            'managers' => $managers,
            'supervisors' => $supervisors,
            'staffMembers' => $staffMembers,
            'viewMode' => $viewMode,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isMarketing(), 403, 'Hanya tim Pemasaran yang dapat mengajukan kesepakatan brief klien baru.');

        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'client_contact' => ['nullable', 'string', 'max:150'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:3000'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:start_date'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ]);

        $brief = ClientBrief::create([
            'client_name' => $validated['client_name'],
            'client_contact' => $validated['client_contact'] ?? null,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'priority' => $validated['priority'],
            'start_date' => $validated['start_date'],
            'due_date' => $validated['due_date'],
            'attachment' => $request->file('attachment')?->store('briefs', 'public'),
            'created_by' => $user->id,
            'status' => ClientBriefStatus::PendingGm,
        ]);

        $gms = User::where('role', UserRole::GeneralManager)->get();
        $this->notifications->notifyMany(
            $gms,
            'brief',
            'Kesepakatan Brief Klien Baru',
            "{$user->name} menginput brief '{$brief->title}' ({$brief->client_name}).",
            route('briefs.index')
        );

        $this->audit->log($user, 'brief.created', $brief, "Membuat brief klien '{$brief->title}' ({$brief->client_name}).");

        return back()->with('success', 'Kesepakatan klien berhasil dikirim ke General Manager.');
    }

    public function forwardToManager(Request $request, ClientBrief $brief): RedirectResponse
    {
        $gm = $request->user();
        abort_unless($gm->isGeneralManager(), 403, 'Hanya General Manager yang dapat meneruskan brief klien ke Manajer.');

        if ($brief->status !== ClientBriefStatus::PendingGm) {
            throw ValidationException::withMessages(['brief' => 'Brief klien ini sudah diteruskan sebelumnya.']);
        }

        $validated = $request->validate([
            'manager_id' => ['required', 'exists:users,id'],
            'gm_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $manager = User::findOrFail($validated['manager_id']);
        if ($manager->role !== UserRole::Manager) {
            throw ValidationException::withMessages(['manager_id' => 'Penerima tahap ini harus ber-role Manajer Divisi (Level 4).']);
        }

        $brief->update([
            'gm_id' => $gm->id,
            'gm_note' => $validated['gm_note'] ?? null,
            'division_id' => $manager->division_id,
            'manager_id' => $manager->id,
            'status' => ClientBriefStatus::PendingManager,
        ]);

        $this->notifications->notify(
            $manager,
            'brief',
            'Brief Klien Diteruskan GM',
            "{$gm->name} meneruskan brief '{$brief->title}' ke divisi Anda.",
            route('briefs.index')
        );

        $this->audit->log($gm, 'brief.forwarded_manager', $brief, "GM meneruskan brief '{$brief->title}' ke Manajer {$manager->name}.");

        return back()->with('success', "Brief klien berhasil dibicarakan & diteruskan ke Manajer {$manager->name}.");
    }

    public function forwardToSupervisor(Request $request, ClientBrief $brief): RedirectResponse
    {
        $manager = $request->user();
        abort_unless(
            $manager->role === UserRole::Manager && ($brief->manager_id === $manager->id || $brief->division_id === $manager->division_id),
            403,
            'Anda tidak memiliki wewenang meneruskan brief klien ini.'
        );

        if ($brief->status !== ClientBriefStatus::PendingManager) {
            throw ValidationException::withMessages(['brief' => 'Status brief belum/sudah melewati tahap Manajer.']);
        }

        $validated = $request->validate([
            'supervisor_id' => ['required', 'exists:users,id'],
            'manager_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $supervisor = User::findOrFail($validated['supervisor_id']);
        if ($supervisor->role !== UserRole::Supervisor || $supervisor->division_id !== $brief->division_id) {
            throw ValidationException::withMessages(['supervisor_id' => 'Supervisor harus berasal dari divisi terkait.']);
        }

        $brief->update([
            'manager_id' => $manager->id,
            'manager_note' => $validated['manager_note'] ?? null,
            'supervisor_id' => $supervisor->id,
            'status' => ClientBriefStatus::PendingSupervisor,
        ]);

        $this->notifications->notify(
            $supervisor,
            'brief',
            'Delegasi Brief Klien dari Manajer',
            "{$manager->name} mendelegasikan brief '{$brief->title}' kepada Anda.",
            route('briefs.index')
        );

        $this->audit->log($manager, 'brief.forwarded_supervisor', $brief, "Manajer {$manager->name} mendelegasikan brief '{$brief->title}' ke Supervisor {$supervisor->name}.");

        return back()->with('success', "Brief klien diteruskan ke Supervisor {$supervisor->name}.");
    }

    public function assignToStaff(Request $request, ClientBrief $brief): RedirectResponse
    {
        $supervisor = $request->user();
        abort_unless(
            $supervisor->role === UserRole::Supervisor && ($brief->supervisor_id === $supervisor->id || $brief->division_id === $supervisor->division_id),
            403,
            'Anda tidak memiliki wewenang membagikan brief klien ini ke karyawan.'
        );

        if (! in_array($brief->status, [ClientBriefStatus::PendingSupervisor, ClientBriefStatus::AssignedToStaff], true)) {
            throw ValidationException::withMessages(['brief' => 'Brief klien ini tidak sedang berada di tahap penugasan Supervisor.']);
        }

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
            'task_title' => ['nullable', 'string', 'max:180'],
            'supervisor_note' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:'.$brief->start_date->toDateString()],
        ]);

        $staff = User::findOrFail($validated['user_id']);
        if (! $staff->role->isExecutor() || $staff->division_id !== $brief->division_id) {
            throw ValidationException::withMessages(['user_id' => 'Pelaksana tugas harus Karyawan / Magang / PKL pada divisi yang sama.']);
        }

        $subTitle = filled($validated['task_title'] ?? null)
            ? "[Klien: {$brief->client_name}] {$validated['task_title']}"
            : "[Klien: {$brief->client_name}] {$brief->title}";

        Task::create([
            'user_id' => $staff->id,
            'assigned_by' => $supervisor->id,
            'client_brief_id' => $brief->id,
            'title' => $subTitle,
            'description' => $brief->description
                .($brief->gm_note ? "\n\nCatatan GM: {$brief->gm_note}" : '')
                .($brief->manager_note ? "\nCatatan Manajer: {$brief->manager_note}" : '')
                .(filled($validated['supervisor_note'] ?? null) ? "\nArahan Supervisor: {$validated['supervisor_note']}" : ''),
            'priority' => $brief->priority,
            'start_date' => $brief->start_date->toDateString(),
            'due_date' => $validated['due_date'] ?? $brief->due_date->toDateString(),
            'status' => ActivityStatus::Process,
            'attachment' => $brief->attachment,
        ]);

        $brief->update([
            'supervisor_id' => $supervisor->id,
            'supervisor_note' => $validated['supervisor_note'] ?? $brief->supervisor_note,
            'status' => ClientBriefStatus::AssignedToStaff,
        ]);

        $this->notifications->notify(
            $staff,
            'brief',
            'Penugasan Proyek Klien',
            "{$supervisor->name} menugaskan bagian '{$subTitle}' kepada Anda.",
            route('tasks.index')
        );

        $this->audit->log($supervisor, 'brief.assigned_staff', $brief, "Supervisor {$supervisor->name} menugaskan '{$subTitle}' ke {$staff->name}.");

        return back()->with('success', "Tugas klien berhasil ditugaskan ke {$staff->name}.");
    }

    public function addComment(Request $request, ClientBrief $brief): RedirectResponse
    {
        $user = $request->user();
        abort_unless($this->canAccessBrief($user, $brief), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        BriefComment::create([
            'client_brief_id' => $brief->id,
            'user_id' => $user->id,
            'body' => $validated['body'],
        ]);

        $participantIds = collect([
            $brief->created_by,
            $brief->gm_id,
            $brief->manager_id,
            $brief->supervisor_id,
            ...$brief->tasks()->pluck('user_id')->all(),
        ])->filter()->unique()->reject(fn ($id) => $id === $user->id)->values();

        if ($participantIds->isNotEmpty()) {
            $recipients = User::whereIn('id', $participantIds)->get();
            $this->notifications->notifyMany(
                $recipients,
                'brief',
                "Catatan Baru pada Brief {$brief->client_name}",
                "{$user->name}: {$validated['body']}",
                route('briefs.index')
            );
        }

        return back()->with('success', 'Catatan diskusi brief berhasil ditambahkan.');
    }

    private function canAccessBrief(User $user, ClientBrief $brief): bool
    {
        if ($user->isBoss() || $user->role->isMultiDivisionLeader()) {
            return true;
        }

        if ($user->id === $brief->created_by || $user->id === $brief->manager_id || $user->id === $brief->supervisor_id) {
            return true;
        }

        if ($brief->division_id && $user->division_id === $brief->division_id) {
            return true;
        }

        return $brief->tasks()->where('user_id', $user->id)->exists();
    }
}
