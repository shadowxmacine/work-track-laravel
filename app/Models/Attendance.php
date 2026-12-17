<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\PunctualityStatus;
use App\Enums\WorkMode;
use App\Traits\BelongsToEmployee;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'user_id',
    'work_date',
    'clock_in',
    'punctuality_status',
    'work_mode',
    'clock_in_ip',
    'latitude',
    'longitude',
    'location_label',
    'clock_in_status',
    'clock_out',
    'clock_out_status',
    'note',
])]
class Attendance extends Model
{
    use BelongsToEmployee;

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'punctuality_status' => PunctualityStatus::class,
            'work_mode' => WorkMode::class,
            'latitude' => 'float',
            'longitude' => 'float',
            'clock_in_status' => AttendanceStatus::class,
            'clock_out_status' => AttendanceStatus::class,
        ];
    }

    protected function formattedDate(): Attribute
    {
        return Attribute::get(fn () => $this->work_date
            ->locale('id')
            ->translatedFormat('l, d F Y'));
    }

    protected function monthLabel(): Attribute
    {
        return Attribute::get(fn () => $this->work_date
            ->locale('id')
            ->translatedFormat('F Y'));
    }

    protected function clockInShort(): Attribute
    {
        return Attribute::get(fn () => $this->clock_in ? substr($this->clock_in, 0, 5) : '-');
    }

    protected function clockOutShort(): Attribute
    {
        return Attribute::get(fn () => $this->clock_out ? substr($this->clock_out, 0, 5) : null);
    }

    protected function durationMinutes(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->clock_in || ! $this->clock_out) {
                return 0;
            }

            $start = Carbon::parse($this->work_date->toDateString().' '.$this->clock_in);
            $end = Carbon::parse($this->work_date->toDateString().' '.$this->clock_out);

            return $end->greaterThanOrEqualTo($start)
                ? (int) $start->diffInMinutes($end)
                : 0;
        });
    }

    protected function durationLabel(): Attribute
    {
        return Attribute::get(function () {
            if ($this->punctuality_status === PunctualityStatus::Alpha && ! $this->clock_in) {
                return 'Alpha';
            }

            if (! $this->clock_out) {
                return '-';
            }

            if (! $this->clock_in) {
                return 'Format tidak valid';
            }

            $minutes = $this->duration_minutes;
            $hours = intdiv($minutes, 60);
            $mins = $minutes % 60;

            return sprintf('%02d jam %02d menit', $hours, $mins);
        });
    }
}
