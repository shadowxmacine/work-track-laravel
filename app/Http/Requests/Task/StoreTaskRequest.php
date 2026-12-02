<?php

namespace App\Http\Requests\Task;

use App\Enums\TaskPriority;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isManager() ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'exists:users,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'start_date' => ['required', 'date'],
            'due_date' => ['required', 'date', 'after_or_equal:start_date'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $target = User::find($this->integer('user_id'));
                $leader = $this->user();
                if (! $target || ! $leader) {
                    return;
                }

                if ($target->id === $leader->id || ! $leader->canViewEmployee($target)) {
                    $validator->errors()->add('user_id', 'Anda hanya dapat memberi tugas kepada bawahan dalam lingkup divisi Anda.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Pilih penerima tugas.',
            'title.required' => 'Judul tugas wajib diisi.',
            'description.required' => 'Deskripsi tugas wajib diisi.',
            'due_date.after_or_equal' => 'Deadline tidak boleh sebelum tanggal mulai.',
            'attachment.image' => 'Lampiran tugas harus berupa foto/gambar (JPG, PNG, WEBP).',
        ];
    }
}
