<?php

namespace App\Http\Requests\DonationSchedule;

use App\Models\DonationSchedule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMobileUnitScheduleRequest extends BaseDonationScheduleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge($this->baseScheduleRules(500), [
            'region_id' => 'required|integer|exists:regions,id',
            'partner_institution' => 'required|string|max:160',
            'venue_name' => 'required|string|max:160',
            'venue_address' => 'required|string|max:280',
            'latitude' => 'required|numeric|between:-11.5,6.5',
            'longitude' => 'required|numeric|between:94.5,141.5',
            'target_bags' => 'required|integer|min:10|max:2000',
            'publication_status' => [
                'required',
                'string',
                Rule::in([DonationSchedule::PUBLICATION_DRAFT, DonationSchedule::PUBLICATION_PUBLISHED]),
            ],
        ]);
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->validateUddOwnership($validator, 'Anda hanya berwenang menjadwalkan agenda Mobile Unit untuk unit UDD instansi Anda sendiri.')) {
                    return;
                }

                $this->validateSessionIntervals($validator, 'jam pelaksanaan acara');
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return array_merge($this->baseSessionMessages(500, 'unit UDD PMI', 'kegiatan Mobile Unit'), [
            'region_id.required' => 'Pilih wilayah kabupaten/kota lokasi kegiatan eksternal.',
            'region_id.exists' => 'Wilayah kabupaten/kota yang dipilih tidak terdaftar.',
            'partner_institution.required' => 'Nama instansi mitra penyelenggara wajib diisi.',
            'venue_name.required' => 'Nama gedung atau titik lokasi acara mitra wajib diisi.',
            'venue_address.required' => 'Alamat lengkap lokasi kegiatan eksternal wajib diisi.',
            'latitude.required' => 'Titik koordinat lintang (latitude) lokasi wajib ditentukan pada peta.',
            'latitude.between' => 'Koordinat lintang lokasi berada di luar jangkauan wilayah layanan.',
            'longitude.required' => 'Titik koordinat bujur (longitude) lokasi wajib ditentukan pada peta.',
            'longitude.between' => 'Koordinat bujur lokasi berada di luar jangkauan wilayah layanan.',
            'target_bags.required' => 'Target perolehan kantong darah kegiatan wajib diisi.',
            'target_bags.min' => 'Target perolehan minimal kegiatan Mobile Unit adalah 10 kantong darah.',
            'target_bags.max' => 'Target perolehan maksimal kegiatan Mobile Unit adalah 2.000 kantong darah.',
            'publication_status.required' => 'Pilih status publikasi awal acara (Draf atau Dipublikasikan).',
            'publication_status.in' => 'Status publikasi tidak valid.',
        ]);
    }
}
