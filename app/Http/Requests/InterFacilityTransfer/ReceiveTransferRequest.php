<?php

namespace App\Http\Requests\InterFacilityTransfer;

use Illuminate\Foundation\Http\FormRequest;

class ReceiveTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isHospitalStaff() || $user->isAdmin());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'seal_intact' => ['required', 'boolean'],
            'arrival_temperature_c' => ['required', 'numeric', 'between:-40,40'],
            'received_ok' => ['required', 'array', 'min:1'],
            'received_ok.*' => ['required', 'integer', 'min:0', 'max:50'],
            'rejected_damaged' => ['required', 'array', 'min:1'],
            'rejected_damaged.*' => ['required', 'integer', 'min:0', 'max:50'],
            'receipt_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'seal_intact.required' => 'Konfirmasi keutuhan segel fisik coolbox wajib dipilih.',
            'arrival_temperature_c.required' => 'Suhu tiba coolbox di laboratorium BDRS (°C) wajib dicatat.',
            'arrival_temperature_c.between' => 'Suhu tiba harus berada dalam rentang -40 °C hingga 40 °C.',
            'received_ok.required' => 'Jumlah kantong diterima layak wajib diisi untuk setiap item.',
            'rejected_damaged.required' => 'Jumlah kantong ditolak/rusak wajib diisi untuk setiap item.',
        ];
    }
}
