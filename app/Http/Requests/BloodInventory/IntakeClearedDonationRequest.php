<?php

namespace App\Http\Requests\BloodInventory;

use Illuminate\Foundation\Http\FormRequest;

class IntakeClearedDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'blood_donation_id' => ['required', 'integer', 'exists:blood_donations,id'],
            'storage_unit_code' => ['required', 'string', 'min:3', 'max:80'],
            'storage_temperature_c' => ['required', 'numeric', 'between:-40,40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blood_donation_id.required' => 'Pilih kantong darah lolos Lab IMLTD terlebih dahulu.',
            'storage_unit_code.required' => 'Kode kulkas / rak penyimpanan wajib diisi.',
            'storage_temperature_c.required' => 'Suhu kulkas penyimpanan (°C) wajib dicatat.',
        ];
    }
}
