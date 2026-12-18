<?php

namespace App\Http\Requests\MedicalVerification;

use App\Enums\VerificationDecision;
use App\Http\Requests\InstitutionalFormRequest;

class RejectOrReviseBloodRequest extends InstitutionalFormRequest
{
    public function authorize(): bool
    {
        return $this->authorizeUddOrAdmin();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('review_notes')) {
            $this->merge(['review_notes' => trim((string) $this->input('review_notes'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $allowedDecisions = implode(',', [
            VerificationDecision::NEED_REVISION->value,
            VerificationDecision::REJECTED->value,
        ]);

        return [
            'decision' => 'required|string|in:'.$allowedDecisions,
            'review_notes' => 'required|string|min:15|max:1000',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $pairs = [
            ['decision.required', 'Pilih jenis tindak lanjut verifikasi (Minta Revisi Data atau Tolak Medis).'],
            ['decision.in', 'Keputusan tindak lanjut verifikasi tidak valid.'],
            ['review_notes.required', 'Catatan resmi verifikasi medis wajib diisi sebagai acuan perbaikan atau alasan penolakan bagi pemohon.'],
            ['review_notes.min', 'Catatan resmi verifikasi minimal terdiri dari 15 karakter agar instruksi medis jelas.'],
            ['review_notes.max', 'Catatan resmi verifikasi maksimal terdiri dari 1.000 karakter.'],
        ];

        return array_column($pairs, 1, 0);
    }
}
