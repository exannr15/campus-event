<?php

declare(strict_types=1);

namespace App\Http\Requests\Event;

use App\Enums\EventOrganizerRole;
use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventOrganizerRequest extends FormRequest
{
    use SanitizesInput;

    protected function prepareForValidation(): void
    {
        $this->sanitizeStrings(['email']);
    }

    public function authorize(): bool
    {
        return $this->user()?->isPanitia() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'exists:users,email'],
            'role' => [
                'required',
                'string',
                Rule::in([
                    EventOrganizerRole::CO_ORGANIZER->value,
                    EventOrganizerRole::GATE_SCANNER->value,
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.required' => 'Email akun panitia wajib diisi.',
            'email.exists' => 'Akun dengan email tersebut tidak ditemukan.',
            'role.in' => 'Peran petugas harus CO_ORGANIZER atau GATE_SCANNER.',
        ];
    }
}
