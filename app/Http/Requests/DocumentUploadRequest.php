<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class DocumentUploadRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to upload documents.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->can('create', Document::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:2', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', Rule::in(['policy', 'handbook', 'template', 'report', 'other'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'visibility' => ['sometimes', Rule::in(['organization', 'department', 'selected_users', 'admins_only'])],
            'access_scope' => ['sometimes', Rule::in(['all_staff', 'department_only', 'selected_users', 'admins_only', 'private'])],
            'allowed_user_ids' => ['nullable', 'array'],
            'allowed_user_ids.*' => ['integer', 'exists:users,id'],
            'is_public_to_staff' => ['sometimes', 'boolean'],
            'file' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg',
            ],
        ];
    }

    /**
     * Validate visibility-specific required fields.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $scope = $this->input('visibility') ?? $this->input('access_scope');

                if (in_array($scope, ['department', 'department_only'], true) && blank($this->input('department_id'))) {
                    $validator->errors()->add('department_id', 'Please select a department when restricting access to Department Only.');
                }

                if ($scope === 'selected_users' && empty($this->input('allowed_user_ids', []))) {
                    $validator->errors()->add('allowed_user_ids', 'Please select at least one user when sharing with Selected Users.');
                }
            },
        ];
    }
}
