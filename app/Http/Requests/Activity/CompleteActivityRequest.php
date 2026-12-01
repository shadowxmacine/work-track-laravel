<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;

class CompleteActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity && $this->user()?->id === $activity->user_id;
    }

    public function rules(): array
    {
        return [
            'completion_proof' => ['required', 'string', 'min:5', 'max:2000'],
            'proof_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'complete_task' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'completion_proof.required' => 'Bukti penyelesaian wajib diisi sebelum menandai aktivitas selesai.',
            'completion_proof.min' => 'Jelaskan bukti penyelesaian minimal 5 karakter.',
            'proof_file.mimes' => 'File bukti harus berupa JPG, PNG, WEBP, atau PDF.',
            'proof_file.max' => 'Ukuran file bukti maksimal 4 MB.',
        ];
    }
}
