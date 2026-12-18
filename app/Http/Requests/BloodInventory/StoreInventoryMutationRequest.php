<?php

namespace App\Http\Requests\BloodInventory;

use App\Enums\InventoryMutationType;
use App\Http\Requests\InstitutionalFormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryMutationRequest extends InstitutionalFormRequest
{
    public function authorize(): bool
    {
        return $this->authorizeUddOrAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $type = (string) $this->input('mutation_type');

        return [
            'blood_unit_id' => 'required|integer|exists:blood_units,id',
            'mutation_type' => 'required|string|in:'.implode(',', InventoryMutationType::manualValues()),
            'destination_facility_id' => [
                'nullable',
                'integer',
                'exists:facilities,id',
                Rule::requiredIf($type === InventoryMutationType::INTER_UDD_TRANSFER->value),
            ],
            'reference_code' => 'nullable|string|max:64',
            'recipient_name' => [
                'nullable',
                'string',
                'max:120',
                Rule::requiredIf($type === InventoryMutationType::PATIENT_TRANSFUSION->value),
            ],
            'handover_temperature_c' => $this->coldChainTemperatureRule(false),
            'reason_notes' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf($type === InventoryMutationType::EXPIRED_DAMAGED->value),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pairs = [
            ['blood_unit_id.required', 'Pilih kantong darah dari inventori terlebih dahulu.'],
            ['blood_unit_id.exists', 'Kantong darah yang dipilih tidak ditemukan dalam inventori.'],
            ['mutation_type.required', 'Jenis mutasi pengeluaran atau status stok wajib dipilih.'],
            ['destination_facility_id.required', 'Fasilitas tujuan (RS/BDRS atau UDD) wajib dipilih untuk mutasi transfer antar-faskes.'],
            ['recipient_name.required', 'Nama pasien atau penerima wajib diisi untuk pengeluaran transfusi pasien.'],
            ['handover_temperature_c.between', 'Suhu kantong saat pengeluaran harus berada dalam rentang -40 °C hingga 40 °C.'],
            ['reason_notes.required', 'Alasan pemusnahan / berita acara afkir wajib diisi untuk mutasi rusak/kedaluwarsa.'],
        ];

        return array_column($pairs, 1, 0);
    }
}
