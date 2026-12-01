<?php

namespace App\Enums;

enum ActivityStatus: string
{
    case Process = 'Proses';
    case Completed = 'Complete';

    public function label(): string
    {
        return match ($this) {
            self::Process => 'Dalam Proses',
            self::Completed => 'Selesai',
        };
    }

    public function badgeTone(): string
    {
        return match ($this) {
            self::Process => 'warning',
            self::Completed => 'success',
        };
    }

    public function next(): self
    {
        return $this === self::Process ? self::Completed : self::Process;
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $status) => [$status->value => $status->label()])
            ->all();
    }
}
