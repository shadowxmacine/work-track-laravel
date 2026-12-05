<?php

namespace App\Enums;

enum ClientBriefStatus: string
{
    case PendingGm = 'pending_gm';
    case PendingManager = 'pending_manager';
    case PendingSupervisor = 'pending_supervisor';
    case AssignedToStaff = 'assigned_to_staff';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::PendingGm => 'Di General Manager',
            self::PendingManager => 'Di Manajer Divisi',
            self::PendingSupervisor => 'Di Supervisor',
            self::AssignedToStaff => 'Dikerjakan Karyawan',
            self::Completed => 'Tuntas',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::PendingGm => 'warning',
            self::PendingManager => 'info',
            self::PendingSupervisor => 'purple',
            self::AssignedToStaff => 'info',
            self::Completed => 'success',
        };
    }

    public function stepNumber(): int
    {
        return match ($this) {
            self::PendingGm => 3,
            self::PendingManager => 4,
            self::PendingSupervisor => 5,
            self::AssignedToStaff, self::Completed => 6,
        };
    }
}
