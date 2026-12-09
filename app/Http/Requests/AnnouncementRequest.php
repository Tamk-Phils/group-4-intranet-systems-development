<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AnnouncementRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->is_active && $this->user()->isManagerOrAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:200'],
            'category' => ['required', Rule::in(['general', 'urgent', 'policy', 'event', 'it'])],
            'visibility' => ['sometimes', Rule::in(['organization', 'department', 'private'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'recipient_ids' => ['nullable', 'array'],
            'recipient_ids.*' => ['integer', 'exists:users,id'],
            'body' => ['required', 'string', 'min:5', 'max:5000'],
            'status' => ['sometimes', Rule::in(['draft', 'published', 'archived'])],
            'is_pinned' => ['sometimes', 'boolean'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'attachment' => ['nullable', 'file', 'max:5120', 'mimes:pdf,doc,docx,txt,png,jpg,jpeg'],
        ];
    }

    /**
     * Validate visibility-specific required fields.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $visibility = $this->input('visibility', filled($this->input('department_id')) ? 'department' : 'organization');

                if ($visibility === 'department' && blank($this->input('department_id'))) {
                    $validator->errors()->add('department_id', 'Please select a department for department-specific announcements.');
                }

                if ($visibility === 'private' && empty($this->input('recipient_ids', []))) {
                    $validator->errors()->add('recipient_ids', 'Please select at least one recipient for private/targeted announcements.');
                }
            },
        ];
    }
}
