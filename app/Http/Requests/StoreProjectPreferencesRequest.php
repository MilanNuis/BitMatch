<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectPreferencesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'preferences' => ['nullable', 'array', 'max:2'],
            'preferences.*.rank' => ['required', Rule::in([1, 2])],
            'preferences.*.project_assignment_id' => [
                'required',
                'integer',
                'exists:project_assignments,id',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'preferences.max' => 'Je kunt maximaal 2 voorkeuren kiezen.',
        ];
    }
}
