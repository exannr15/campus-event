<?php

declare(strict_types=1);

namespace App\Http\Requests\Ticket;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;

class ClaimTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $eventId = (int) $this->route('event');
        $event = $eventId > 0 ? Event::query()->select(['id', 'price'])->find($eventId) : null;
        $isPaidEvent = $event !== null && $event->price > 0;

        return [
            'payment_proof' => $isPaidEvent
                ? ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']
                : ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_proof.required' => 'Bukti transfer pembayaran wajib diunggah untuk event berbayar.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa file gambar.',
            'payment_proof.mimes' => 'Format gambar bukti pembayaran harus JPG, JPEG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran file bukti pembayaran maksimal 2 MB.',
        ];
    }
}
