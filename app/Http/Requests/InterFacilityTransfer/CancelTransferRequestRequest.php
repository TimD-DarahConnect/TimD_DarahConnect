<?php

namespace App\Http\Requests\InterFacilityTransfer;

use App\Models\BloodTransferRequest;
use Illuminate\Foundation\Http\FormRequest;

class CancelTransferRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        /** @var BloodTransferRequest|null $transfer */
        $transfer = $this->route('transfer');

        if ($user === null || $transfer === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isHospitalStaff()
            && (! $user->facility_id || (int) $transfer->requesting_facility_id === (int) $user->facility_id);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cancellation_reason' => trim((string) $this->input('cancellation_reason', '')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cancellation_reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancellation_reason.required' => 'Alasan pembatalan Surat Permintaan Darah (SPD) wajib diisi.',
            'cancellation_reason.min' => 'Alasan pembatalan SPD minimal 10 karakter.',
            'cancellation_reason.max' => 'Alasan pembatalan SPD maksimal 500 karakter.',
        ];
    }
}
