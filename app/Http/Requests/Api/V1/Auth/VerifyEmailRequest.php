<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => strtolower(trim($this->email ?? '')),
            'code' => trim($this->code ?? ''),
        ]);
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email:rfc',
                'exists:pending_registrations,email',
            ],

            'code' => [
                'required',
                'digits:6',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'البريد الإلكتروني مطلوب.',
            'email.email' => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.exists' => 'لا يوجد طلب تسجيل بهذا البريد الإلكتروني.',

            'code.required' => 'رمز التحقق مطلوب.',
            'code.digits' => 'يجب أن يتكون رمز التحقق من 6 أرقام.',
        ];
    }
}
