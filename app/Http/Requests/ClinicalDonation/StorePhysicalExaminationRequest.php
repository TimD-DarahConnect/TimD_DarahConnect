<?php

namespace App\Http\Requests\ClinicalDonation;

use App\Enums\PhysicalExaminationStatus;
use App\Enums\UserRole;
use App\Models\PhysicalExamination;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePhysicalExaminationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isUddStaff() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'arm_skin_healthy' => $this->boolean('arm_skin_healthy'),
            'clinical_notes' => $this->filled('clinical_notes') ? trim((string) $this->input('clinical_notes')) : null,
            'override_deferral_type' => $this->filled('override_deferral_type') ? trim((string) $this->input('override_deferral_type')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'donor_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', UserRole::PENDONOR->value),
            ],
            'donor_booking_id' => ['nullable', 'integer', 'exists:donor_bookings,id'],
            'donor_commitment_id' => ['nullable', 'integer', 'exists:donor_commitments,id'],
            'checkin_channel' => [
                'required',
                'string',
                Rule::in([
                    PhysicalExamination::CHANNEL_BOOKING_QR,
                    PhysicalExamination::CHANNEL_EMERGENCY_PLEDGE,
                    PhysicalExamination::CHANNEL_WALK_IN,
                ]),
            ],
            'systolic_bp' => ['required', 'integer', 'min:50', 'max:250'],
            'diastolic_bp' => ['required', 'integer', 'min:30', 'max:160', 'lt:systolic_bp'],
            'hemoglobin_level' => ['required', 'numeric', 'min:5.0', 'max:25.0'],
            'weight_kg' => ['required', 'numeric', 'min:30.0', 'max:250.0'],
            'body_temperature_c' => ['required', 'numeric', 'min:34.0', 'max:42.0'],
            'pulse_bpm' => ['required', 'integer', 'min:35', 'max:180'],
            'arm_skin_healthy' => ['required', 'boolean'],
            'override_deferral_type' => [
                'nullable',
                'string',
                Rule::in([PhysicalExaminationStatus::DEFERRED_PERMANENT->value]),
            ],
            'clinical_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'donor_id.required' => 'Pilih data pendonor yang akan diperiksa terlebih dahulu.',
            'donor_id.exists' => 'Data pendonor tidak valid atau bukan akun pendonor terdaftar.',
            'systolic_bp.required' => 'Tekanan darah sistolik (mmHg) wajib diisi.',
            'systolic_bp.min' => 'Nilai tekanan darah sistolik tidak valid (minimal 50 mmHg).',
            'systolic_bp.max' => 'Nilai tekanan darah sistolik melebihi batas instrumen (maksimal 250 mmHg).',
            'diastolic_bp.required' => 'Tekanan darah diastolik (mmHg) wajib diisi.',
            'diastolic_bp.lt' => 'Tekanan darah diastolik harus lebih rendah dari tekanan darah sistolik.',
            'hemoglobin_level.required' => 'Kadar hemoglobin (Hb) hasil uji jari wajib diisi.',
            'hemoglobin_level.min' => 'Nilai kadar Hb tidak valid (minimal 5.0 g/dL).',
            'hemoglobin_level.max' => 'Nilai kadar Hb melebihi batas instrumen (maksimal 25.0 g/dL).',
            'weight_kg.required' => 'Berat badan terukur di lokasi (kg) wajib diisi.',
            'weight_kg.min' => 'Nilai berat badan minimal 30 kg.',
            'body_temperature_c.required' => 'Suhu tubuh pendonor (°C) wajib diisi.',
            'pulse_bpm.required' => 'Frekuensi denyut nadi (bpm) wajib diisi.',
            'clinical_notes.max' => 'Catatan pemeriksaan klinis maksimal 1000 karakter.',
        ];
    }
}
