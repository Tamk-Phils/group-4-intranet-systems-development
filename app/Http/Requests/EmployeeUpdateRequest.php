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

        return $actor !== null && $target !== null && $actor->can('update', $target);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $actor = $this->user();
        /** @var User|null $target */
        $target = $this->route('employee');

        $rules = [
            'phone' => ['nullable', 'string', 'max:40'],
            'office_location' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'avatar' => ['nullable', 'image', 'max:2048'],
            'password' => ['nullable', 'string', 'min:8'],
        ];

        // Department Heads & Admins can edit directory fields for scoped staff
        if ($actor?->isManagerOrAdmin()) {
            $rules['name'] = ['required', 'string', 'max:120'];
            $rules['email'] = ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($target?->id)];
            $rules['job_title'] = ['nullable', 'string', 'max:120'];
        } else {
            // Standard employee updates permitted personal contact/bio/avatar/password fields
            $rules['name'] = ['sometimes', 'string', 'max:120'];
        }

        if ($actor?->isAdmin()) {
            $rules['employee_code'] = ['nullable', 'string', 'max:30', Rule::unique('users', 'employee_code')->ignore($target?->id)];
            $rules['department_id'] = ['nullable', 'integer', 'exists:departments,id'];
            $rules['manager_id'] = ['nullable', 'integer', 'exists:users,id'];
            $rules['hired_at'] = ['nullable', 'date'];

            if ($target !== null && $actor->can('manageStatus', $target)) {
                $rules['is_active'] = ['sometimes', 'boolean'];
            }

            if ($target !== null && $actor->can('assignRole', $target)) {
                $allowedRoles = $actor->isSuperAdmin()
                    ? [User::ROLE_SUPER_ADMIN, User::ROLE_ADMIN, User::ROLE_DEPARTMENT_HEAD, User::ROLE_EMPLOYEE]
                    : [User::ROLE_DEPARTMENT_HEAD, User::ROLE_EMPLOYEE];
                $rules['role'] = ['sometimes', Rule::in($allowedRoles)];
            }
        }

        return $rules;
    }
}
