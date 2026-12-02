<?php

namespace App\Http\Requests\Activity;

use Illuminate\Foundation\Http\FormRequest;

class UpdateActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $activity = $this->route('activity');

        return $activity
            && $this->user()?->id === $activity->user_id
            && ! $activity->isCompleted()
            && ! ($activity->task?->isCompleted() ?? false);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:500'],
            'detail' => ['required', 'string', 'max:2000'],
            'edit_reason' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Aktivitas wajib diisi.',
            'detail.required' => 'Detail aktivitas wajib diisi.',
            'edit_reason.required' => 'Alasan perubahan aktivitas wajib diisi dengan jelas.',
            'edit_reason.min' => 'Alasan perubahan minimal 5 karakter.',
        ];
    }
}
