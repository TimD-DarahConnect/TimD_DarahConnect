<?php

namespace App\Http\Requests\InterFacilityTransfer;

use App\Http\Requests\InstitutionalFormRequest;

class DispatchTransferRequest extends InstitutionalFormRequest
{
    public function authorize(): bool
    {
        return $this->authorizeUddOrAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeUpperInput('coolbox_seal_number');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'coolbox_seal_number' => ['required', 'string', 'min:4', 'max:64', 'regex:/^[A-Z0-9\-_\/]+$/'],
            'courier_name' => 'required|string|min:3|max:120',
            'departure_temperature_c' => $this->coldChainTemperatureRule(true),
            'authorization_notes' => 'nullable|string|max:1000',
            'approved_quantities' => 'required|array|min:1',
            'approved_quantities.*' => 'required|integer|min:0|max:50',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pairs = [
            ['coolbox_seal_number.required', 'Nomor segel fisik coolbox pengiriman wajib dicatat.'],
            ['coolbox_seal_number.regex', 'Nomor segel coolbox hanya boleh berisi huruf kapital, angka, tanda hubung (-), garis bawah (_), atau garis miring (/).'],
            ['courier_name.required', 'Nama petugas pengantar atau kurir ekspedisi medis wajib diisi.'],
            ['departure_temperature_c.required', 'Suhu keberangkatan coolbox (°C) wajib dicatat untuk menjamin rantai dingin.'],
            ['departure_temperature_c.between', 'Suhu keberangkatan harus berada dalam rentang -40 °C hingga 40 °C.'],
            ['approved_quantities.required', 'Jumlah kantong yang diotorisasi untuk setiap komponen wajib diisi.'],
        ];

        return array_column($pairs, 1, 0);
    }
}
