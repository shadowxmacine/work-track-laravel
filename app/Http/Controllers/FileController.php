<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\ClientBrief;
use App\Models\Leave;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FileController extends Controller
{
    public function taskAttachment(Request $request, Task $task): BinaryFileResponse
    {
        $viewer = $request->user();
        abort_unless(
            $viewer && ($viewer->id === $task->assigned_by || $viewer->canViewEmployee($task->user)),
            403
        );

        return $this->servePublicFile($task->attachment, $request->boolean('download'));
    }

    public function taskProof(Request $request, Task $task): BinaryFileResponse
    {
        $viewer = $request->user();
        abort_unless(
            $viewer && ($viewer->id === $task->assigned_by || $viewer->canViewEmployee($task->user)),
            403
        );

        return $this->servePublicFile($task->proof_file, $request->boolean('download'));
    }

    public function activityProof(Request $request, Activity $activity): BinaryFileResponse
    {
        $viewer = $request->user();
        $activity->loadMissing('task', 'user');

        abort_unless(
            $viewer && (
                $viewer->canViewEmployee($activity->user)
                || ($activity->task && $viewer->id === $activity->task->assigned_by)
            ),
            403
        );

        return $this->servePublicFile($activity->proof_file, $request->boolean('download'));
    }

    public function leaveAttachment(Request $request, Leave $leave): BinaryFileResponse
    {
        $this->authorizeEmployee($leave->user);

        return $this->servePublicFile($leave->attachment, $request->boolean('download'));
    }

    public function briefAttachment(Request $request, ClientBrief $brief): BinaryFileResponse
    {
        $viewer = $request->user();
        $brief->loadMissing('creator', 'task');

        abort_unless(
            $viewer && (
                $viewer->isBoss()
                || $viewer->role->isMultiDivisionLeader()
                || $viewer->id === $brief->created_by
                || $viewer->id === $brief->manager_id
                || $viewer->id === $brief->supervisor_id
                || ($brief->division_id && $viewer->division_id === $brief->division_id)
                || ($brief->creator?->division_id && $viewer->division_id === $brief->creator->division_id)
                || ($brief->task && $viewer->id === $brief->task->user_id)
            ),
            403
        );

        return $this->servePublicFile($brief->attachment, $request->boolean('download'));
    }

    public function avatar(Request $request, User $user): BinaryFileResponse
    {
        abort_unless($request->user() !== null, 403);

        return $this->servePublicFile($user->avatar, false);
    }

    private function servePublicFile(?string $path, bool $download = false): BinaryFileResponse
    {
        $disk = Storage::disk('public');
        abort_unless($path && $disk->exists($path), 404, 'Berkas tidak ditemukan.');

        $fullPath = $disk->path($path);
        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        $filename = basename($path);

        if ($download) {
            return response()->download($fullPath, $filename, [
                'Content-Type' => $mimeType,
            ]);
        }

        return response()->file($fullPath, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
        ]);
    }
}
