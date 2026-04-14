<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OnboardingRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'developer_type' => [
                'required',
                Rule::in(config('onboarding.developer_types', [])),
            ],
            'class_id' => ['required', 'integer', 'exists:classes,id'],
            'skills' => ['required', 'array', 'min:1'],
            'skills.*.skill_id' => ['nullable', 'integer', 'exists:skills,id'],
            'skills.*.custom_skill_name' => ['nullable', 'string', 'max:100'],
            'skills.*.proficiency_level' => [
                'required',
                Rule::in(config('onboarding.proficiency_levels', [])),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'skills.required' => 'Add at least one skill.',
            'skills.min' => 'Add at least one skill.',
            'class_id.required' => 'Selecteer je klas.',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function validatedWithNormalizedSkills(): array
    {
        $validated = $this->validated();

        $validated['skills'] = collect($validated['skills'])
            ->filter(function (array $skill): bool {
                return ! empty($skill['skill_id']) || ! empty($skill['custom_skill_name']);
            })
            ->map(function (array $skill): array {
                return [
                    'skill_id' => $skill['skill_id'] ?? null,
                    'custom_skill_name' => $skill['custom_skill_name'] ?? null,
                    'proficiency_level' => $skill['proficiency_level'],
                ];
            })
            ->values()
            ->all();

        return $validated;
    }
}
