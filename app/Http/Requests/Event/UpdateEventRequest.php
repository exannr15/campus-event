<?php

declare(strict_types=1);

namespace App\Http\Requests\Event;

use App\Enums\EventStatus;
use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    use SanitizesInput;

    protected function prepareForValidation(): void
    {
        $this->sanitizeStrings(['title', 'description', 'location', 'payment_info']);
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
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_date' => ['sometimes', 'date'],
            'location' => ['sometimes', 'string', 'max:255'],
            'price' => ['sometimes', 'integer', 'min:0'],
            'payment_info' => ['nullable', 'string', 'max:1000'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'total_quota' => ['sometimes', 'integer', 'min:1'],
            'price' => ['sometimes', 'nullable', 'integer', 'min:0'],
            'status' => [
                'sometimes',
                'string',
                Rule::in(array_map(fn (EventStatus $s): string => $s->value, EventStatus::cases())),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'price.integer' => 'Nominal HTM harus berupa angka.',
            'price.min' => 'Nominal HTM tidak boleh negatif.',
        ];
    }
}
