<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        foreach (['name', 'email', 'whatsapp'] as $field) {
            $value = $this->input($field);
            if (! is_string($value)) {
                continue;
            }

            $value = trim($value);

            if ($field === 'name') {
                $normalized[$field] = $value;
            } elseif ($field === 'email') {
                $normalized[$field] = mb_strtolower($value);
            } else {
                $phoneNumber = preg_replace('/[\s().-]+/', '', $value);

                if (is_string($phoneNumber)) {
                    if (str_starts_with($phoneNumber, '08')) {
                        $phoneNumber = '+62'.substr($phoneNumber, 1);
                    } elseif (str_starts_with($phoneNumber, '628')) {
                        $phoneNumber = '+'.$phoneNumber;
                    }

                    $normalized[$field] = $phoneNumber;
                }
            }
        }

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'whatsapp' => [
                'required',
                'string',
                'max:16',
                'regex:/^\+628(?:1[1-9]|2[1-3]|3[1-8]|5[1-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/D',
            ],
            'password' => [
                'required',
                'string',
                'confirmed',
                Password::min(12)->max(72)->mixedCase()->numbers()->symbols(),
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (is_string($value) && strlen($value) > 72) {
                        $fail('Password tidak boleh lebih dari 72 byte.');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Masukkan nomor ponsel Indonesia yang valid, seperti 081234567890.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password_confirmation.required' => 'Konfirmasi password wajib diisi.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama lengkap',
            'email' => 'email',
            'whatsapp' => 'nomor WhatsApp',
            'password' => 'password',
            'password_confirmation' => 'konfirmasi password',
        ];
    }
}
