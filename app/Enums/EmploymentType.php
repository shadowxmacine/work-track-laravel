<?php

namespace App\Enums;

enum EmploymentType: string
{
    case Permanent = 'Tetap';
    case Contract = 'Kontrak';
    case Intern = 'Magang';
    case Pkl = 'PKL';

    public function badgeTone(): string
    {
        return match ($this) {
            self::Permanent => 'success',
            self::Contract => 'info',
            self::Intern, self::Pkl => 'neutral',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(fn (self $type) => [$type->value => $type->value])
            ->all();
    }
}
