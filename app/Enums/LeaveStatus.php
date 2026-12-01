<?php

namespace App\Enums;

enum LeaveStatus: string
{
    case PendingAdmin = 'pending_admin';
    case PendingBoss = 'pending_boss';
    case RejectedAdmin = 'rejected_admin';
    case Approved = 'approved';
    case RejectedBoss = 'rejected_boss';

    public function label(): string
    {
        return match ($this) {
            self::PendingAdmin => 'Menunggu Cek Admin',
            self::PendingBoss => 'Valid (Menunggu Boss)',
            self::RejectedAdmin => 'Ditolak Admin',
            self::Approved => 'Disetujui Boss',
            self::RejectedBoss => 'Ditolak Boss',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::PendingAdmin => 'warning',
            self::PendingBoss => 'info',
            self::RejectedAdmin, self::RejectedBoss => 'danger',
            self::Approved => 'success',
        };
    }
}
