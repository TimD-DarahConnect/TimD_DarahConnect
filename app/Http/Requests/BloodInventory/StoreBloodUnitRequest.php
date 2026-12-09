<?php

namespace App\Http\Requests\BloodInventory;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBloodUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'bag_barcode' => Str::upper(trim((string) $this->input('bag_barcode', ''))),
            'storage_unit_code' => trim((string) $this->input('storage_unit_code', '')),
            'imltd_lab_ref' => Str::upper(trim((string) $this->input('imltd_lab_ref', ''))),
            'notes' => $this->filled('notes') ? trim((string) $this->input('notes')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bag_barcode' => ['required', 'string', 'min:6', 'max:48', 'unique:blood_units,bag_barcode'],
            'blood_donation_id' => ['nullable', 'integer'],
            'blood_type' => ['required', Rule::in(BloodType::values())],
            'rhesus' => ['required', Rule::in(Rhesus::values())],
            'component_type' => ['required', Rule::in(BloodComponent::values())],
            'volume_ml' => ['required', 'integer', 'min:50', 'max:600'],
            'collection_date' => ['required', 'date', 'before_or_equal:today'],
            'expires_at' => ['nullable', 'date', 'after:collection_date'],
            'storage_unit_code' => ['required', 'string', 'min:3', 'max:64'],
            'storage_temperature_c' => ['required', 'numeric', 'min:-40.0', 'max:35.0'],
            'imltd_lab_ref' => ['required', 'string', 'min:4', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $component = BloodComponent::tryFrom((string) $this->input('component_type'));
            if (! $component instanceof BloodComponent) {
                return;
            }

            $temp = (float) $this->input('storage_temperature_c');
            if (! $component->isTemperatureWithinRange($temp)) {
                $validator->errors()->add(
                    'storage_temperature_c',
                    "Suhu penyimpanan {$temp} °C melanggar standar rantai dingin komponen {$component->value} ({$component->storageTempLabel()})."
                );
            }

            if ($this->filled('expires_at') && $this->filled('collection_date')) {
                $collection = Carbon::parse((string) $this->input('collection_date'));
                $expires = Carbon::parse((string) $this->input('expires_at'));
                $maxExpiry = $collection->copy()->addDays($component->shelfLifeDays());

                if ($expires->gt($maxExpiry)) {
                    $validator->errors()->add(
                        'expires_at',
                        "Tanggal kedaluwarsa komponen {$component->value} maksimal {$component->shelfLifeDays()} hari sejak tanggal sadap ({$maxExpiry->translatedFormat('d M Y')})."
                    );
                }
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bag_barcode.required' => 'Nomor barcode kantong darah wajib diisi.',
            'bag_barcode.unique' => 'Nomor barcode kantong darah ini sudah terdaftar dalam inventori.',
            'blood_type.required' => 'Golongan darah ABO wajib dipilih.',
            'rhesus.required' => 'Faktor Rhesus wajib dipilih.',
            'component_type.required' => 'Jenis komponen darah (WB/PRC/TC/FFP) wajib dipilih.',
            'volume_ml.required' => 'Volume kantong darah (ml) wajib diisi.',
            'collection_date.required' => 'Tanggal sadap/pengambilan darah wajib diisi.',
            'collection_date.before_or_equal' => 'Tanggal sadap tidak boleh melebihi hari ini.',
            'expires_at.after' => 'Tanggal kedaluwarsa harus lebih lambat daripada tanggal sadap.',
            'storage_unit_code.required' => 'Kode kulkas / rak penyimpanan wajib diisi.',
            'storage_temperature_c.required' => 'Suhu kulkas terukur (°C) wajib diisi untuk audit rantai dingin.',
            'imltd_lab_ref.required' => 'Nomor referensi kelulusan uji lab IMLTD Non-Reaktif wajib diisi.',
        ];
    }
}
