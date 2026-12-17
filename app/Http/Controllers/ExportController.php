<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ExcelExportService;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function __construct(private readonly ExcelExportService $excel) {}

    public function attendance(User $employee): StreamedResponse
    {
        $this->authorizeEmployee($employee);

        $rows = $employee->attendances()
            ->latest('work_date')
            ->get()
            ->values()
            ->map(fn ($item, $i) => [
                $i + 1,
                $item->formatted_date,
                $item->work_mode?->value ?? 'WFO',
                $item->clock_in_short,
                $item->clock_out_short ?? 'Belum Absen',
                $item->duration_label,
                $item->punctuality_status?->value ?? '-',
                $item->clock_in_status->value,
                $item->location_label ?? '-',
                $item->note ?? '-',
            ]);

        return $this->excel->download(
            "Rekap_Absensi_{$employee->username}.xlsx",
            'LAPORAN REKAP ABSENSI KARYAWAN',
            $employee,
            ['No', 'Tanggal', 'Mode', 'Jam Masuk', 'Jam Keluar', 'Durasi', 'Kehadiran', 'Verifikasi', 'Lokasi', 'Keterangan'],
            $rows
        );
    }

    public function overtime(User $employee): StreamedResponse
    {
        $this->authorizeEmployee($employee);

        $rows = $employee->overtimes()
            ->with('assigner')
            ->latest('overtime_date')
            ->get()
            ->values()
            ->map(fn ($item, $i) => [
                $i + 1,
                $item->formatted_date,
                $item->started_short,
                $item->ended_short,
                $item->duration_breakdown,
                $item->agenda,
                $item->official_note,
                $item->assigner?->name ?? 'Manajer',
            ]);

        return $this->excel->download(
            "Rekap_Lembur_{$employee->username}.xlsx",
            'LAPORAN REKAP LEMBUR KARYAWAN',
            $employee,
            ['No', 'Tanggal', 'Datang', 'Pulang', 'Durasi + Lembur', 'Agenda', 'Nota Dinas', 'Diberikan Oleh'],
            $rows
        );
    }

    public function activity(User $employee): StreamedResponse
    {
        $this->authorizeEmployee($employee);

        $rows = $employee->activities()
            ->with('task')
            ->latest('logged_date')
            ->get()
            ->values()
            ->map(fn ($item, $i) => [
                $i + 1,
                $item->formatted_logged_date,
                $item->task?->title ?? '-',
                $item->title,
                $item->start_date->format('d-m-Y'),
                $item->end_date->format('d-m-Y'),
                $item->status->label(),
                $item->detail,
                $item->completion_proof ?? '-',
            ]);

        return $this->excel->download(
            "Rekap_Aktivitas_{$employee->username}.xlsx",
            'LAPORAN REKAP AKTIVITAS KARYAWAN',
            $employee,
            ['No', 'Tanggal Catat', 'Tugas Terkait', 'Aktivitas', 'Mulai', 'Selesai', 'Status', 'Detail', 'Bukti Selesai'],
            $rows
        );
    }
}
