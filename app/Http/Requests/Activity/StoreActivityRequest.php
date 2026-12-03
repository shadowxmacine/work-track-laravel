<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;

class StoreActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return ($this->user()?->role->level() ?? 99) <= 4;
    }

    public function rules(): array
    {
        return [
            'task_id' => ['required', 'exists:tasks,id'],
            'title' => ['required', 'string', 'max:500'],
            'detail' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'task_id.required' => 'Pilih tugas dari manajer yang sedang dikerjakan.',
            'title.required' => 'Judul progres harian wajib diisi.',
            'detail.required' => 'Catatan progres pekerjaan hari ini wajib diisi.',
        ];
    }
}
