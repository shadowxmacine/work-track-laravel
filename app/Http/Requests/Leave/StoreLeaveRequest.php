<?php

namespace App\Http\Requests\Leave;

use App\Enums\LeaveType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreLeaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() && $this->user()->role->canSubmitLeave();
    }

    public function rules(): array
    {
        return [
            'leave_type' => ['required', Rule::enum(LeaveType::class)],
            'leave_detail' => ['nullable', 'string', 'max:100'],
            'special_note' => ['nullable', 'string', 'max:1000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = LeaveType::tryFrom((string) $this->input('leave_type'));
                if (! $type) {
                    return;
                }

                $detail = trim((string) $this->input('leave_detail', ''));
                $user = $this->user();

                if ($type === LeaveType::Annual) {
                    if ($detail === '' || ! array_key_exists($detail, LeaveType::ANNUAL_DETAILS)) {
                        $validator->errors()->add('leave_detail', 'Pilih keterangan Cuti Tahunan (Lebaran, Imlek, Natal, Waisak, Nyepi, atau Reguler).');
                    }
                }

                if ($type === LeaveType::Special) {
                    if ($detail === '' || ! array_key_exists($detail, LeaveType::SPECIAL_DETAILS)) {
                        $validator->errors()->add('leave_detail', 'Pilih sub-kategori Cuti Khusus terlebih dahulu.');

                        return;
                    }

                    if ($detail === 'Melahirkan' && $user && ! $user->isFemale()) {
                        $validator->errors()->add('leave_detail', 'Cuti Melahirkan hanya tersedia untuk karyawan perempuan.');
                    }

                    if ($detail === 'Other' && blank($this->input('special_note'))) {
                        $validator->errors()->add('special_note', 'Keterangan khusus wajib diisi jika memilih Other.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'leave_type.required' => 'Jenis cuti wajib dipilih.',
            'end_date.after_or_equal' => 'Tanggal selesai cuti tidak boleh sebelum tanggal mulai.',
            'reason.required' => 'Alasan cuti wajib diisi.',
        ];
    }
}
