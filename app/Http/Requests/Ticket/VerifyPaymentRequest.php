<?php

declare(strict_types=1);

namespace App\Http\Requests\Ticket;

use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyPaymentRequest extends FormRequest
{
    use SanitizesInput;

    protected function prepareForValidation(): void
    {
        $this->sanitizeStrings(['rejection_reason']);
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
            'action' => ['required', 'string', Rule::in(['approve', 'reject'])],
            'rejection_reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Aksi verifikasi (approve atau reject) wajib dipilih.',
            'action.in' => 'Aksi verifikasi harus bernilai approve atau reject.',
        ];
    }
}
