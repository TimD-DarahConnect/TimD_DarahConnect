<?php

namespace App\Http\Requests\DonationSchedule;

use App\Enums\DonationScheduleType;
use App\Models\DonationSchedule;
use Illuminate\Validation\Validator;

class StoreUddScheduleRequest extends BaseDonationScheduleRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return $this->baseScheduleRules(300);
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

                if (! $this->validateUddOwnership($validator, 'Anda hanya berwenang mengelola master jadwal pada gedung UDD instansi Anda sendiri.')) {
                    return;
                }

                $alreadyExists = DonationSchedule::query()
                    ->where('facility_id', (int) $this->input('facility_id'))
                    ->whereDate('service_date', (string) $this->input('service_date'))
                    ->where('schedule_type', DonationScheduleType::UDD_BUILDING->value)
                    ->exists();

                if ($alreadyExists) {
                    $validator->errors()->add('service_date', 'Master jadwal gedung UDD untuk tanggal tersebut sudah terdaftar. Silakan pilih tanggal operasional lain.');

                    return;
                }

                $this->validateSessionIntervals($validator, 'jam operasional gedung');
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->baseSessionMessages(300, 'gedung Unit Donor Darah (UDD)', 'jadwal layanan harian');
    }
}
