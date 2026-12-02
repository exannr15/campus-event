<?php

declare(strict_types=1);

namespace App\Http\Requests\Profile;

use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    use SanitizesInput;

    protected function prepareForValidation(): void
    {
        $this->sanitizeStrings(['name', 'organization_name', 'university', 'phone']);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100', "regex:/^[a-zA-Z\s.']+$/u"],
        ];

        if ($this->user()?->isPanitia()) {
            $rules['organization_name'] = [
                'required',
                'string',
                'min:3',
                'max:255',
                'regex:/^[a-zA-Z0-9\s.\-\/&()]+$/u',
            ];
        } else {
            $rules['university'] = [
                'required',
                'string',
                'min:4',
                'max:255',
                'regex:/^[a-zA-Z0-9\s.\-()]+$/u',
            ];
            $rules['phone'] = [
                'required',
                'string',
                'regex:/^(08|\+628|628)[0-9]{8,12}$/',
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'university.required' => 'Asal universitas wajib diisi.',
            'university.min' => 'Asal universitas minimal 4 karakter.',
            'university.regex' => 'Asal universitas mengandung karakter yang tidak diizinkan.',
            'phone.required' => 'Nomor HP wajib diisi.',
            'phone.regex' => 'Nomor HP harus menggunakan format Indonesia yang valid (08 / 628 / +628).',
            'organization_name.required' => 'Nama organisasi wajib diisi.',
            'organization_name.min' => 'Nama organisasi minimal 3 karakter.',
            'organization_name.regex' => 'Nama organisasi mengandung karakter yang tidak diizinkan.',
        ];
    }
}
