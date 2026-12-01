<?php

namespace App\Http\Controllers;

use App\Models\User;

abstract class Controller
{
    protected function authorizeEmployee(User $employee): void
    {
        abort_unless(auth()->user()?->canViewEmployee($employee), 403);
    }
}
