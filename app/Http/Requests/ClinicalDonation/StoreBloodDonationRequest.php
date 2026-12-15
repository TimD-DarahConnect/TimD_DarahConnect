<?php

namespace App\Http\Requests\ClinicalDonation;

use App\Enums\BloodComponent;
use App\Enums\BloodType;
use App\Enums\Rhesus;
use App\Models\BloodDonation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreBloodDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('bag_barcode')) {
            $this->merge([
                'bag_barcode' => Str::upper(trim((string) $this->input('bag_barcode'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'physical_examination_id' => ['required', 'integer', 'exists:physical_examinations,id'],
            'bag_barcode' => [
                'nullable',
                'string',
                'min:6',
                'max:64',
                'regex:/^[A-Z0-9\-_]+$/',
                Rule::unique('blood_donations', 'bag_barcode'),
            ],
            'component_type' => ['required', 'string', Rule::in(BloodComponent::values())],
            'bag_type' => ['required', 'string', Rule::in(array_keys(BloodDonation::bagTypeOptions()))],
            'volume_ml' => ['required', 'integer', Rule::in([250, 350, 450])],
            'venipuncture_arm' => ['required', 'string', Rule::in(['left', 'right'])],
            'duration_minutes' => ['required', 'integer', 'min:3', 'max:45'],
            'donor_reaction' => ['required', 'string', Rule::in(array_keys(BloodDonation::reactionOptions()))],
            'reaction_notes' => ['nullable', 'string', 'max:1000'],
            'blood_type' => ['nullable', 'string', Rule::in(BloodType::values())],
            'rhesus' => ['nullable', 'string', Rule::in(Rhesus::values())],
            'collected_at' => ['nullable', 'date', 'before_or_equal:now'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'physical_examination_id.required' => 'Pilih pendonor yang sudah lolos pemeriksaan fisik pra-donor terlebih dahulu.',
            'physical_examination_id.exists' => 'Rekam pemeriksaan fisik yang dipilih tidak ditemukan.',
            'bag_barcode.regex' => 'Nomor barcode kantong hanya boleh berisi huruf kapital, angka, tanda hubung (-), atau garis bawah (_).',
            'bag_barcode.unique' => 'Nomor barcode kantong darah ini sudah digunakan pada pengambilan sebelumnya.',
            'component_type.required' => 'Jenis komponen target pengolahan wajib dipilih.',
            'bag_type.required' => 'Jenis kantong darah fisik wajib dipilih.',
            'volume_ml.in' => 'Volume penyadapan harus sesuai standar medis (250 ml, 350 ml, atau 450 ml).',
            'duration_minutes.min' => 'Durasi penyadapan minimal 3 menit.',
            'duration_minutes.max' => 'Durasi penyadapan maksimal 45 menit.',
            'collected_at.before_or_equal' => 'Waktu pengambilan darah tidak boleh melebihi waktu saat ini.',
        ];
    }
}
