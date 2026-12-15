<?php

namespace App\Http\Requests\InterFacilityTransfer;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Enums\UrgencyLevel;
use App\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreTransferRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isHospitalStaff() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'clinical_purpose' => trim((string) $this->input('clinical_purpose', '')),
            'request_notes' => $this->filled('request_notes') ? trim((string) $this->input('request_notes')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'target_udd_facility_id' => [
                'required',
                'integer',
                Rule::exists('facilities', 'id')
                    ->where('type', Facility::TYPE_UDD)
                    ->where('is_active', true),
            ],
            'urgency_level' => ['required', Rule::in(UrgencyLevel::values())],
            'needed_at' => ['required', 'date', 'after:now'],
            'clinical_purpose' => ['required', 'string', 'min:5', 'max:180'],
            'request_notes' => ['nullable', 'string', 'max:1000'],

            'items' => ['required', 'array', 'min:1', 'max:10'],
            'items.*.blood_type' => ['required', Rule::in(BloodType::values())],
            'items.*.rhesus' => ['required', Rule::in(Rhesus::values())],
            'items.*.component_type' => ['required', Rule::in(BloodComponent::values())],
            'items.*.quantity_requested' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.item_notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $items = $this->input('items', []);
            if (! is_array($items)) {
                return;
            }

            $seenKeys = [];
            foreach ($items as $idx => $item) {
                $bt = (string) ($item['blood_type'] ?? '');
                $rh = (string) ($item['rhesus'] ?? '');
                $comp = (string) ($item['component_type'] ?? '');
                if ($bt === '' || $rh === '' || $comp === '') {
                    continue;
                }

                $combo = "{$bt}{$rh}|{$comp}";
                if (isset($seenKeys[$combo])) {
                    $validator->errors()->add(
                        "items.{$idx}.component_type",
                        "Kombinasi {$bt}{$rh} ({$comp}) terduplikasi pada SPD ini. Gabungkan jumlah kantong pada satu baris saja."
                    );
                }
                $seenKeys[$combo] = true;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'target_udd_facility_id.required' => 'Pilih fasilitas UDD PMI tujuan pengiriman SPD.',
            'target_udd_facility_id.exists' => 'Fasilitas tujuan harus merupakan gedung UDD PMI yang aktif.',
            'urgency_level.required' => 'Tingkat urgensi droping wajib dipilih.',
            'needed_at.required' => 'Target waktu kedatangan darah wajib diisi.',
            'needed_at.after' => 'Target waktu kedatangan darah harus berada di waktu mendatang.',
            'clinical_purpose.required' => 'Tujuan klinis / unit layanan RS (misal: ICU / OK / Buffer BDRS) wajib diisi.',
            'items.required' => 'Tambahkan minimal 1 baris rincian komponen dan kuantitas kantong darah.',
            'items.*.quantity_requested.min' => 'Jumlah kantong per baris minimal 1 kantong.',
            'items.*.quantity_requested.max' => 'Jumlah kantong per baris maksimal 50 kantong dalam satu SPD.',
        ];
    }
}
