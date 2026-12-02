<?php

namespace App\Http\Requests\Task;

use Illuminate\Foundation\Http\FormRequest;

class CompleteTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        return $task && $this->user()?->id === $task->user_id;
    }

    public function rules(): array
    {
        return [
            'completion_proof' => ['required', 'string', 'min:5', 'max:2000'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'completion_proof.required' => 'Bukti penyelesaian tugas wajib diisi.',
            'completion_proof.min' => 'Jelaskan bukti penyelesaian minimal 5 karakter.',
            'proof_file.mimes' => 'File bukti harus berupa JPG, PNG, WEBP, atau PDF.',
            'proof_file.max' => 'Ukuran file bukti maksimal 4 MB.',
        ];
    }
}
