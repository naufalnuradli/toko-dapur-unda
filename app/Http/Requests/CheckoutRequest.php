<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        $name = $this->input('name');
        if (is_string($name)) {
            $normalized['name'] = trim($name);
        }

        $whatsapp = $this->input('whatsapp');
        if (is_string($whatsapp)) {
            $phoneNumber = preg_replace('/[\s().-]+/', '', trim($whatsapp));

            if (is_string($phoneNumber)) {
                if (str_starts_with($phoneNumber, '08')) {
                    $phoneNumber = '+62'.substr($phoneNumber, 1);
                } elseif (str_starts_with($phoneNumber, '628')) {
                    $phoneNumber = '+'.$phoneNumber;
                }

                $normalized['whatsapp'] = $phoneNumber;
            }
        }

        $normalized['idempotency_key'] = $this->header('Idempotency-Key');

        $this->merge($normalized);
    }

    public function rules(): array
    {
        return [
            'idempotency_key' => ['required', 'uuid'],
            'name' => ['required', 'string', 'max:255'],
            'whatsapp' => [
                'required',
                'string',
                'max:16',
                'regex:/^\+628(?:1[1-9]|2[1-3]|3[1-8]|5[1-9]|7[7-9]|8[1-9]|9[5-9])[0-9]{6,9}$/D',
            ],
            'payment_method' => ['required', 'string', Rule::in(['qris', 'bri_va', 'cash'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idempotency_key.required' => 'Kunci permintaan checkout wajib disertakan.',
            'idempotency_key.uuid' => 'Kunci permintaan checkout tidak valid. Muat ulang halaman dan coba kembali.',
            'name.required' => 'Nama pemesan wajib diisi.',
            'name.max' => 'Nama pemesan tidak boleh lebih dari 255 karakter.',
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex' => 'Masukkan nomor WhatsApp Indonesia yang valid, seperti 081234567890.',
            'payment_method.required' => 'Metode pembayaran wajib dipilih.',
            'payment_method.in' => 'Metode pembayaran yang dipilih tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'idempotency_key' => 'kunci permintaan checkout',
            'name' => 'nama pemesan',
            'whatsapp' => 'nomor WhatsApp',
            'payment_method' => 'metode pembayaran',
        ];
    }
}
