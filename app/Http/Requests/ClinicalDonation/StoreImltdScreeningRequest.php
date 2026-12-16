<?php

namespace App\Http\Requests\ClinicalDonation;

use App\Models\ImltdScreening;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreImltdScreeningRequest extends FormRequest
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
        $allowedResults = array_keys(ImltdScreening::resultOptions());

        return [
            'blood_donation_id' => ['required', 'integer', 'exists:blood_donations,id'],
            'test_method' => ['required', 'string', Rule::in(array_keys(ImltdScreening::methodOptions()))],
            'hiv_result' => ['required', 'string', Rule::in($allowedResults)],
            'hbsag_result' => ['required', 'string', Rule::in($allowedResults)],
            'hcv_result' => ['required', 'string', Rule::in($allowedResults)],
            'syphilis_result' => ['required', 'string', Rule::in($allowedResults)],
            'disposal_protocol_code' => ['nullable', 'string', 'max:64'],
            'lab_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'blood_donation_id.required' => 'Pilih kantong darah hasil flebotomi yang akan diuji lab IMLTD.',
            'hiv_result.required' => 'Hasil pemeriksaan parameter HIV wajib dipilih.',
            'hbsag_result.required' => 'Hasil pemeriksaan parameter Hepatitis B (HBsAg) wajib dipilih.',
            'hcv_result.required' => 'Hasil pemeriksaan parameter Hepatitis C (Anti-HCV) wajib dipilih.',
            'syphilis_result.required' => 'Hasil pemeriksaan parameter Sifilis wajib dipilih.',
        ];
    }
}
