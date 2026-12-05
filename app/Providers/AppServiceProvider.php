<?php

namespace App\Providers;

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
            if (! $user || ! $user->isAdmin()) {
                $view->with('navAlphaCount', 0)
                    ->with('navLockedCount', 0)
                    ->with('navAlphaAlerts', collect());

                return;
            }

            $attendance = app(AttendanceService::class);
            $alerts = $attendance->alphaAlertsFor($user);
            $locked = $attendance->lockedLeaveStaffFor($user);

            $view->with('navAlphaCount', $alerts->count())
                ->with('navLockedCount', $locked->count())
                ->with('navAlphaAlerts', $alerts);
        });
    }
}
