<?php

namespace App\Http\Requests\BloodInventory;

use App\Enums\InventoryMutationType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryMutationRequest extends FormRequest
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
            'blood_unit_id' => ['required', 'integer', 'exists:blood_units,id'],
            'mutation_type' => ['required', 'string', Rule::in(InventoryMutationType::manualValues())],
            'destination_facility_id' => [
                'nullable',
                'integer',
                'exists:facilities,id',
                Rule::requiredIf(fn (): bool => $this->input('mutation_type') === InventoryMutationType::INTER_UDD_TRANSFER->value),
            ],
            'reference_code' => ['nullable', 'string', 'max:64'],
            'recipient_name' => [
                'nullable',
                'string',
                'max:120',
                Rule::requiredIf(fn (): bool => $this->input('mutation_type') === InventoryMutationType::PATIENT_TRANSFUSION->value),
            ],
            'handover_temperature_c' => ['nullable', 'numeric', 'between:-40,40'],
            'reason_notes' => [
                'nullable',
                'string',
                'max:1000',
                Rule::requiredIf(fn (): bool => $this->input('mutation_type') === InventoryMutationType::EXPIRED_DAMAGED->value),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blood_unit_id.required' => 'Pilih kantong darah dari inventori terlebih dahulu.',
            'blood_unit_id.exists' => 'Kantong darah yang dipilih tidak ditemukan dalam inventori.',
            'mutation_type.required' => 'Jenis mutasi pengeluaran atau status stok wajib dipilih.',
            'destination_facility_id.required' => 'Fasilitas tujuan (RS/BDRS atau UDD) wajib dipilih untuk mutasi transfer antar-faskes.',
            'recipient_name.required' => 'Nama pasien atau penerima wajib diisi untuk pengeluaran transfusi pasien.',
            'handover_temperature_c.between' => 'Suhu kantong saat pengeluaran harus berada dalam rentang -40 °C hingga 40 °C.',
            'reason_notes.required' => 'Alasan pemusnahan / berita acara afkir wajib diisi untuk mutasi rusak/kedaluwarsa.',
        ];
    }
}
