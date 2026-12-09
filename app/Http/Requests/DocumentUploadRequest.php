<?php

namespace App\Http\Requests;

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
        return $this->user() !== null && $this->user()->is_active;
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
            'access_scope' => ['sometimes', Rule::in(['all_staff', 'department_only', 'private'])],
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
     * Ensure department-restricted documents specify a target department.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('access_scope') === 'department_only' && blank($this->input('department_id'))) {
                    $validator->errors()->add('department_id', 'Please select a department when restricting access to Department Only.');
                }
            },
        ];
    }
}
