<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isEmployee() ?? false;
    }

    public function rules(): array
    {
        return [
            'task_id' => ['required', 'exists:tasks,id'],
            'title' => ['required', 'string', 'max:500'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'detail' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'task_id.required' => 'Pilih tugas dari manajer yang sedang dikerjakan.',
            'title.required' => 'Judul progres / aktivitas wajib diisi.',
            'start_date.required' => 'Tanggal mulai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'detail.required' => 'Uraian pekerjaan yang dilakukan hari ini wajib diisi.',
        ];
    }
}
