<?php

declare(strict_types=1);

namespace App\Http\Requests\Event;

use App\Enums\EventStatus;
use App\Support\SanitizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'event_date' => ['required', 'date'],
            'location' => ['required', 'string', 'max:255'],
            'price' => ['sometimes', 'integer', 'min:0'],
            'payment_info' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => (int) $this->input('price', 0) > 0),
            ],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'total_quota' => ['required', 'integer', 'min:1'],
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
