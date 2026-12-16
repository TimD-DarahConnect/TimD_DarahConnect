<?php

namespace App\Http\Requests\InterFacilityTransfer;

use Illuminate\Foundation\Http\FormRequest;

class RejectTransferRequest extends FormRequest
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
            'authorization_notes' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'authorization_notes.required' => 'Alasan resmi penolakan SPD wajib dicantumkan untuk BDRS rumah sakit pemohon.',
            'authorization_notes.min' => 'Alasan penolakan minimal 10 karakter agar jelas bagi pihak BDRS.',
        ];
    }
}
