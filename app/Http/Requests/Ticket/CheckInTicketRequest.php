<?php

declare(strict_types=1);

namespace App\Http\Requests\Ticket;

use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;

class CheckInTicketRequest extends FormRequest
{
    use SanitizesInput;

    protected function prepareForValidation(): void
    {
        $this->sanitizeStrings(['ticket_code']);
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
            'ticket_code' => ['required', 'string', 'max:64'],
        ];
    }
}
