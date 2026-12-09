<?php

namespace App\Http\Requests\TransfusionHandover;

use App\Models\CrossmatchTest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreCrossmatchTestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isHospitalStaff() || $user->isUddStaff() || $user->isAdmin());
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'patient_sample_code' => Str::upper(trim((string) $this->input('patient_sample_code', ''))),
            'lab_notes' => $this->filled('lab_notes') ? trim((string) $this->input('lab_notes')) : null,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $agglutinationLevels = ['negative', '1+', '2+', '3+', '4+', 'hemolysis'];

        return [
            'blood_request_id' => ['required', 'integer', 'exists:blood_requests,id'],
            'blood_unit_id' => ['required', 'integer', 'exists:blood_units,id'],
            'patient_sample_code' => ['required', 'string', 'min:4', 'max:48'],
            'test_method' => [
                'required',
                'string',
                Rule::in([CrossmatchTest::METHOD_GEL_CARD, CrossmatchTest::METHOD_TUBE_AHG]),
            ],
            'major_phase' => ['required', 'string', Rule::in($agglutinationLevels)],
            'minor_phase' => ['required', 'string', Rule::in($agglutinationLevels)],
            'auto_control' => ['required', 'string', Rule::in(['negative', 'positive'])],
            'direct_coombs' => ['required', 'string', Rule::in(['negative', 'positive'])],
            'lab_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blood_request_id.required' => 'Pilih permohonan darah pasien yang akan diuji silang serasi.',
            'blood_unit_id.required' => 'Pilih kantong darah donor kandidat dari inventori tersedia.',
            'patient_sample_code.required' => 'Nomor tabung sampel darah pasien (EDTA/Serum) wajib diisi.',
            'test_method.required' => 'Metode uji silang serasi laboratorium wajib dipilih.',
            'major_phase.required' => 'Hasil reaksi Fase Mayor wajib dipilih.',
            'minor_phase.required' => 'Hasil reaksi Fase Minor wajib dipilih.',
            'auto_control.required' => 'Hasil pemeriksaan Auto-Control wajib dipilih.',
            'direct_coombs.required' => 'Hasil pemeriksaan Direct Antiglobulin Test (DCT) wajib dipilih.',
        ];
    }
}
