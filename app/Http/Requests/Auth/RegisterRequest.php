<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Enums\UserRole;
use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    use SanitizesInput;

    protected function prepareForValidation(): void
    {
        $this->sanitizeStrings(['name', 'email', 'organization_name', 'university', 'nim', 'phone']);
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = $this->input('role');

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100', "regex:/^[a-zA-Z\s.']+$/u"],
            'email' => [
                'required',
                'string',
                'email:rfc',
                'max:255',
                'regex:/^[^@\s]+@[^@\s]+\.[a-zA-Z]{2,}$/',
                Rule::unique('users', 'email'),
            ],
            'role' => ['required', 'string', Rule::in([UserRole::MAHASISWA->value, UserRole::PANITIA->value])],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
        ];

        if ($role === UserRole::PANITIA->value) {
            $rules['organization_name'] = [
                'required',
                'string',
                'min:3',
                'max:255',
                'regex:/^[a-zA-Z0-9\s.\-\/&()]+$/u',
            ];
        }

        if ($role === UserRole::MAHASISWA->value) {
            $rules['university'] = [
                'required',
                'string',
                'min:4',
                'max:255',
                'regex:/^[a-zA-Z0-9\s.\-()]+$/u',
            ];
            $rules['nim'] = [
                'required',
                'string',
                'regex:/^[0-9]{6,15}$/',
                Rule::unique('users', 'nim'),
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
            'name.max' => 'Nama lengkap maksimal 100 karakter.',
            'name.regex' => 'Nama lengkap hanya boleh berisi huruf, spasi, titik, atau tanda petik.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.regex' => 'Email harus memiliki domain dan ekstensi TLD yang valid (contoh: nama@gmail.com).',
            'email.unique' => 'Email sudah terdaftar.',
            'role.required' => 'Peran akun wajib dipilih.',
            'role.in' => 'Peran akun harus Mahasiswa atau Panitia.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.mixed' => 'Kata sandi harus mengandung kombinasi huruf besar dan huruf kecil.',
            'password.numbers' => 'Kata sandi harus mengandung minimal satu angka.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'nim.required' => 'NIM wajib diisi untuk pendaftar Mahasiswa.',
            'nim.regex' => 'NIM harus berupa angka murni sebanyak 6 sampai 15 digit.',
            'nim.unique' => 'NIM sudah terdaftar.',
            'university.required' => 'Asal universitas wajib diisi untuk pendaftar Mahasiswa.',
            'university.min' => 'Asal universitas minimal 4 karakter.',
            'university.regex' => 'Asal universitas hanya boleh berisi huruf, angka, spasi, titik, tanda hubung, atau tanda kurung.',
            'phone.required' => 'Nomor HP wajib diisi untuk pendaftar Mahasiswa.',
            'phone.regex' => 'Nomor HP harus menggunakan format Indonesia yang valid (awalan 08, 628, atau +628, total 10–15 digit).',
            'organization_name.required' => 'Nama organisasi / himpunan / fakultas wajib diisi untuk Panitia.',
            'organization_name.min' => 'Nama organisasi minimal 3 karakter.',
            'organization_name.regex' => 'Nama organisasi mengandung karakter yang tidak diizinkan.',
        ];
    }
}
