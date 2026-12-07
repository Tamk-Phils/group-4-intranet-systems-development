<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to update the employee profile.
     */
    public function authorize(): bool
    {
        $actor = $this->user();
        /** @var User|null $target */
        $target = $this->route('employee');

        if ($actor === null || $target === null) {
            return false;
        }

        return $actor->isAdmin() || $actor->id === $target->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $target */
        $target = $this->route('employee');
        $isAdmin = $this->user()?->isAdmin() ?? false;

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->id)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'password' => ['nullable', 'string', 'min:8'],
        ];

        if ($isAdmin) {
            $rules['role'] = ['sometimes', Rule::in(['admin', 'manager', 'employee'])];
            $rules['department_id'] = ['nullable', 'integer', 'exists:departments,id'];
            $rules['is_active'] = ['sometimes', 'boolean'];
        }

        return $rules;
    }
}
