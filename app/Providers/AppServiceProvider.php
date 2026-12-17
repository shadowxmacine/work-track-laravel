<?php

namespace App\Providers;

use App\Enums\ActivityStatus;
use App\Enums\ClientBriefStatus;
use App\Enums\LeaveStatus;
use App\Models\ClientBrief;
use App\Models\Leave;
use App\Models\User;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('components.layout.navbar', function ($view): void {
            $user = auth()->user();
            if (! $user) {
                $view->with('navAlphaCount', 0)
                    ->with('navLockedCount', 0)
                    ->with('navAlphaAlerts', collect())
                    ->with('navUnreadCount', 0)
                    ->with('navRecentNotifications', collect());

                return;
            }

            $recentNotifications = $user->userNotifications()->latest()->limit(6)->get();
            $unreadCount = $user->unreadUserNotificationsCount();

            if (! $user->isAdmin()) {
                $view->with('navAlphaCount', 0)
                    ->with('navLockedCount', 0)
                    ->with('navAlphaAlerts', collect())
                    ->with('navUnreadCount', $unreadCount)
                    ->with('navRecentNotifications', $recentNotifications);

                return;
            }

            $attendance = app(AttendanceService::class);
            $alerts = $attendance->alphaAlertsFor($user);
            $locked = $attendance->lockedLeaveStaffFor($user);

            $view->with('navAlphaCount', $alerts->count())
                ->with('navLockedCount', $locked->count())
                ->with('navAlphaAlerts', $alerts)
                ->with('navUnreadCount', $unreadCount)
                ->with('navRecentNotifications', $recentNotifications);
        });

        View::composer('components.layout.sidebar', function ($view): void {
            $user = auth()->user();
            if (! $user) {
                $view->with('sidebarBadges', []);

                return;
            }

            $pendingBriefs = match (true) {
                $user->isGeneralManager() => ClientBrief::where('status', ClientBriefStatus::PendingGm)->count(),
                $user->role->value === 'manajer' => ClientBrief::where('status', ClientBriefStatus::PendingManager)->where('manager_id', $user->id)->count(),
                $user->role->value === 'supervisor' => ClientBrief::where('status', ClientBriefStatus::PendingSupervisor)->where('supervisor_id', $user->id)->count(),
                default => 0,
            };

            $pendingAdminLeaves = in_array($user->role->value, ['manajer', 'general_manager', 'hrd'], true)
                ? Leave::whereIn('user_id', User::subordinatesOf($user)->pluck('id'))
                    ->where('status', LeaveStatus::PendingAdmin)
                    ->count()
                : 0;

            $pendingBossLeaves = $user->isBoss()
                ? Leave::where('status', LeaveStatus::PendingBoss)->count()
                : 0;

            $pendingTasks = $user->role->level() <= 4
                ? $user->tasks()->where('status', ActivityStatus::Process)->count()
                : 0;

            $view->with('sidebarBadges', [
                'briefs.index' => $pendingBriefs,
                'tasks.index' => $pendingTasks,
                'admin.leaves.index' => $pendingAdminLeaves,
                'boss.leaves.index' => $pendingBossLeaves,
            ]);
        });
    }
}
