<?php

namespace App\Http\Requests\InterFacilityTransfer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class DispatchTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('coolbox_seal_number')) {
            $this->merge([
                'coolbox_seal_number' => Str::upper(trim((string) $this->input('coolbox_seal_number'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'coolbox_seal_number' => ['required', 'string', 'min:4', 'max:64', 'regex:/^[A-Z0-9\-_\/]+$/'],
            'courier_name' => ['required', 'string', 'min:3', 'max:120'],
            'departure_temperature_c' => ['required', 'numeric', 'between:-40,40'],
            'authorization_notes' => ['nullable', 'string', 'max:1000'],
            'approved_quantities' => ['required', 'array', 'min:1'],
            'approved_quantities.*' => ['required', 'integer', 'min:0', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'coolbox_seal_number.required' => 'Nomor segel fisik coolbox pengiriman wajib dicatat.',
            'coolbox_seal_number.regex' => 'Nomor segel coolbox hanya boleh berisi huruf kapital, angka, tanda hubung (-), garis bawah (_), atau garis miring (/).',
            'courier_name.required' => 'Nama petugas pengantar atau kurir ekspedisi medis wajib diisi.',
            'departure_temperature_c.required' => 'Suhu keberangkatan coolbox (°C) wajib dicatat untuk menjamin rantai dingin.',
            'departure_temperature_c.between' => 'Suhu keberangkatan harus berada dalam rentang -40 °C hingga 40 °C.',
            'approved_quantities.required' => 'Jumlah kantong yang diotorisasi untuk setiap komponen wajib diisi.',
        ];
    }
}
