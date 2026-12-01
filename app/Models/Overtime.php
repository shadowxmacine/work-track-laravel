<?php

namespace App\Models;

use App\Traits\BelongsToEmployee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'assigned_by',
    'overtime_date',
    'started_at',
    'ended_at',
    'agenda',
    'official_note',
])]
class Overtime extends Model
{
    use BelongsToEmployee;

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    protected function casts(): array
    {
        return [
            'overtime_date' => 'date',
        ];
    }

    protected function formattedDate(): Attribute
    {
        return Attribute::get(fn () => $this->overtime_date
            ->locale('id')
            ->translatedFormat('d F Y'));
    }

    protected function monthLabel(): Attribute
    {
        return Attribute::get(fn () => $this->overtime_date
            ->locale('id')
            ->translatedFormat('F Y'));
    }

    protected function startedShort(): Attribute
    {
        return Attribute::get(fn () => substr((string) $this->started_at, 0, 5));
    }

    protected function endedShort(): Attribute
    {
        return Attribute::get(fn () => substr((string) $this->ended_at, 0, 5));
    }

    protected function durationMinutes(): Attribute
    {
        return Attribute::get(function () {
            $start = Carbon::parse($this->overtime_date->toDateString().' '.$this->started_at);
            $end = Carbon::parse($this->overtime_date->toDateString().' '.$this->ended_at);

            if ($end->lessThan($start)) {
                $end->addDay();
            }

            return (int) $start->diffInMinutes($end);
        });
    }

    protected function durationBreakdown(): Attribute
    {
        return Attribute::get(function () {
            $total = $this->duration_minutes;

            if ($total > 480) {
                $overtimeMinutes = $total - 480;

                return sprintf(
                    '8 jam + %d jam %d menit',
                    intdiv($overtimeMinutes, 60),
                    $overtimeMinutes % 60
                );
            }

            return sprintf('%d jam %d menit', intdiv($total, 60), $total % 60);
        });
    }
}
