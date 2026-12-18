<?php

namespace App\Http\Requests\DonationSchedule;

use App\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class BaseDonationScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->hasRole('petugas_udd', 'admin');
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseScheduleRules(int $maxQuota): array
    {
        return [
            'facility_id' => [
                'required',
                'integer',
                Rule::exists('facilities', 'id')->where(
                    fn ($query) => $query->where('type', Facility::TYPE_UDD)->where('is_active', true)
                ),
            ],
            'service_date' => 'required|date|after_or_equal:today',
            'title' => 'required|string|max:160',
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i|after:opening_time',
            'notes' => 'nullable|string|max:600',
            'sessions' => 'required|array|min:1|max:8',
            'sessions.*.session_label' => 'required|string|max:80',
            'sessions.*.start_time' => 'required|date_format:H:i',
            'sessions.*.end_time' => 'required|date_format:H:i',
            'sessions.*.quota_total' => "required|integer|min:5|max:{$maxQuota}",
        ];
    }

    protected function validateUddOwnership(Validator $validator, string $errorMessage): bool
    {
        $facilityId = (int) $this->input('facility_id');
        $user = $this->user();

        if ($user && $user->isUddStaff() && $user->facility_id && (int) $user->facility_id !== $facilityId) {
            $validator->errors()->add('facility_id', $errorMessage);

            return false;
        }

        return true;
    }

    protected function validateSessionIntervals(Validator $validator, string $windowLabel): void
    {
        $opening = (string) $this->input('opening_time');
        $closing = (string) $this->input('closing_time');
        $intervals = [];

        foreach (array_values((array) $this->input('sessions', [])) as $idx => $session) {
            $start = (string) ($session['start_time'] ?? '');
            $end = (string) ($session['end_time'] ?? '');
            $rowNum = $idx + 1;

            if ($end <= $start) {
                $validator->errors()->add("sessions.{$idx}.end_time", "Jam selesai Sesi #{$rowNum} harus lebih akhir daripada jam mulai.");

                continue;
            }

            if ($start < $opening || $end > $closing) {
                $validator->errors()->add("sessions.{$idx}.start_time", "Rentang jam Sesi #{$rowNum} ({$start}–{$end}) harus berada di dalam {$windowLabel} ({$opening}–{$closing}).");
            }

            foreach ($intervals as $prev) {
                if ($start < $prev['end'] && $prev['start'] < $end) {
                    $validator->errors()->add("sessions.{$idx}.start_time", "Jam Sesi #{$rowNum} ({$start}–{$end}) bertabrakan dengan {$prev['label']} ({$prev['start']}–{$prev['end']}).");
                    break;
                }
            }

            $intervals[] = ['label' => $session['session_label'] ?? "Sesi #{$rowNum}", 'start' => $start, 'end' => $end];
        }
    }

    /**
     * @return array<string, string>
     */
    protected function baseSessionMessages(int $maxQuota, string $unitLabel = 'UDD', string $eventLabel = 'kegiatan'): array
    {
        return [
            'facility_id.required' => "Pilih {$unitLabel} penyelenggara.",
            'facility_id.exists' => "Fasilitas {$unitLabel} tidak valid atau sedang tidak aktif.",
            'service_date.required' => "Tanggal pelaksanaan {$eventLabel} wajib diisi.",
            'service_date.after_or_equal' => 'Tanggal pelaksanaan tidak boleh berada di masa lampau.',
            'title.required' => "Nama {$eventLabel} wajib diisi.",
            'opening_time.required' => "Jam mulai {$eventLabel} wajib diisi.",
            'closing_time.required' => "Jam selesai {$eventLabel} wajib diisi.",
            'closing_time.after' => "Jam selesai {$eventLabel} harus lebih akhir dari jam mulai.",
            'sessions.required' => "Tambahkan minimal 1 sesi pelayanan untuk {$eventLabel}.",
            'sessions.*.session_label.required' => 'Nama sesi pelayanan wajib diisi.',
            'sessions.*.start_time.required' => 'Jam mulai sesi wajib diisi.',
            'sessions.*.end_time.required' => 'Jam selesai sesi wajib diisi.',
            'sessions.*.quota_total.required' => 'Kuota pendonor per sesi wajib diisi.',
            'sessions.*.quota_total.min' => 'Kuota minimal per sesi adalah 5 pendonor.',
            'sessions.*.quota_total.max' => "Kuota maksimal per sesi adalah {$maxQuota} pendonor.",
        ];
    }
}
