<?php

namespace App\Http\Requests\SessionBooking;

class RescheduleSessionBookingRequest extends OwnedBookingRequest
{
    /**
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'target_session_id' => 'required|integer|exists:donation_sessions,id',
            'reschedule_note' => 'nullable|string|max:255',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pairs = [
            ['target_session_id.required', 'Pilih sesi jadwal tujuan penjadwalan ulang terlebih dahulu.'],
            ['target_session_id.exists', 'Sesi jadwal tujuan yang dipilih tidak ditemukan.'],
            ['reschedule_note.max', 'Catatan penjadwalan ulang maksimal 255 karakter.'],
        ];

        return array_column($pairs, 1, 0);
    }
}
