<?php

namespace App\Http\Requests\SessionBooking;

class CancelSessionBookingRequest extends OwnedBookingRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'cancellation_reason' => 'required|string|min:8|max:350',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pairs = [
            ['cancellation_reason.required', 'Alasan pembatalan reservasi wajib diisi.'],
            ['cancellation_reason.min', 'Alasan pembatalan minimal terdiri dari 8 karakter.'],
            ['cancellation_reason.max', 'Alasan pembatalan maksimal 350 karakter.'],
        ];

        return array_column($pairs, 1, 0);
    }
}
