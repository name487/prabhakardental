<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VitalSignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return self::vitalRules();
    }

    /** @return array<string, list<string>> */
    public static function vitalRules(): array
    {
        return [
            'systolic' => ['nullable', 'required_with:diastolic', 'integer', 'between:50,300'],
            'diastolic' => ['nullable', 'required_with:systolic', 'integer', 'between:20,200', 'lt:systolic'],
            'pulse' => ['nullable', 'integer', 'between:20,250'],
            'temperature' => ['nullable', 'numeric', 'between:85,115'],
            'oxygen_saturation' => ['nullable', 'integer', 'between:50,100'],
            'blood_sugar' => ['nullable', 'integer', 'between:20,900'],
            'weight' => ['nullable', 'numeric', 'between:1,400'],
            'height' => ['nullable', 'numeric', 'between:30,250'],
        ];
    }
}
