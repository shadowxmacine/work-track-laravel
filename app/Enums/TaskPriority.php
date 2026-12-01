<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Low = 'Rendah';
    case Medium = 'Sedang';
    case High = 'Tinggi';

    public function badgeTone(): string
    {
        return match ($this) {
            self::Low => 'neutral',
            self::Medium => 'info',
            self::High => 'danger',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $p) => [$p->value => $p->value])
            ->all();
    }
}
