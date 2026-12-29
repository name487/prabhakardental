<?php

namespace App\Http\Requests;

use App\Enums\Gender;
use App\Enums\VisitType;
use App\Support\Mobile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PatientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('patients.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => Mobile::normalise($this->input('mobile')) ?: null,
            'name' => trim(preg_replace('/\s+/', ' ', (string) $this->input('name'))),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', Mobile::RULE],
            'date_of_birth' => ['nullable', 'required_without:age', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'age' => ['nullable', 'required_without:date_of_birth', 'integer', 'between:0,120'],
            'gender' => ['required', Rule::enum(Gender::class)],
            'registered_on' => ['required', 'date', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:500'],
            'email' => ['nullable', 'email', 'max:150'],
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'emergency_contact_name' => ['nullable', 'string', 'max:120'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'guardian_name' => ['nullable', 'string', 'max:120', Rule::requiredIf(fn () => $this->isMethod('post') && $this->isMinor())],
            'guardian_relation' => ['nullable', 'string', 'max:40'],
            'guardian_phone' => ['nullable', 'string', 'max:20'],
            'condition_ids' => ['array'],
            'condition_ids.*' => ['integer', 'exists:medical_conditions,id'],
            ...self::historyRules(),
            ...($this->isMethod('post') ? VitalSignRequest::vitalRules() : []),
            'visit_type' => ['nullable', Rule::enum(VisitType::class)],
            'complaint' => ['nullable', 'string', 'max:250'],
            'consent_data' => $this->isMethod('post') ? ['accepted'] : ['nullable'],
            'consent_treatment' => ['nullable', 'boolean'],
            'consent_whatsapp' => ['nullable', 'boolean'],
            'consent_given_by' => ['nullable', 'string', 'max:120'],
            'confirm_duplicate' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, list<string>> */
    public static function historyRules(): array
    {
        return array_fill_keys([
            'other_conditions', 'other_allergies', 'allergy_notes', 'sensitivities', 'sensitivity_notes', 'current_medicines', 'previous_medical_history', 'previous_dental_history', 'notes',
        ], ['nullable', 'string', 'max:2000']);
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'mobile.required' => 'Enter a mobile number. For a child, use the parent\'s or guardian\'s number.',
            'mobile.regex' => 'Enter a 10-digit Indian mobile number, or + and the country code for others.',
            'consent_data.accepted' => 'Record the patient\'s consent to store their data before registering.',
            'guardian_name.required' => 'A parent or guardian is required for patients under 18.',
            'date_of_birth.required_without' => 'Enter an age or date of birth.',
            'age.required_without' => 'Enter an age or date of birth.',
        ];
    }

    private function isMinor(): bool
    {
        if ($this->filled('date_of_birth')) {
            $born = strtotime((string) $this->input('date_of_birth'));

            return $born !== false && $born > strtotime('-18 years');
        }

        return $this->filled('age') && (int) $this->input('age') < 18;
    }
}
