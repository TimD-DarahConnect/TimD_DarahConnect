<?php

namespace App\Http\Requests\TransfusionHandover;

use Illuminate\Foundation\Http\FormRequest;

class StoreBastHandoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && ($user->isHospitalStaff() || $user->isUddStaff() || $user->isAdmin());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'crossmatch_test_id' => ['required', 'integer', 'exists:crossmatch_tests,id'],
            'recipient_name' => ['required', 'string', 'min:3', 'max:120'],
            'recipient_relationship' => ['required', 'string', 'max:60'],
            'recipient_id_number' => ['nullable', 'string', 'max:40'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'handover_temperature_c' => ['required', 'numeric', 'between:-40,40'],
            'bag_visual_ok' => ['accepted'],
            'sign_immediately' => ['nullable', 'boolean'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'crossmatch_test_id.required' => 'Pilih hasil uji crossmatch yang KOMPATIBEL terlebih dahulu.',
            'recipient_name.required' => 'Nama lengkap perwakilan keluarga pasien atau perawat penerima wajib diisi.',
            'recipient_relationship.required' => 'Status/hubungan penerima dengan pasien wajib dipilih.',
            'handover_temperature_c.required' => 'Suhu kantong darah saat serah terima wajib dicatat.',
            'handover_temperature_c.between' => 'Suhu kantong harus berada pada rentang -40 °C hingga 40 °C.',
            'bag_visual_ok.accepted' => 'Pemeriksaan visual fisik kantong darah (utuh, tidak bocor, tidak hemolisis) wajib dikonfirmasi sebelum BAST diterbitkan.',
        ];
    }
}
