<?php

namespace App\Console\Commands;

use App\Services\TransfusionHandover\RequestFulfillmentSyncService;
use Illuminate\Console\Command;

class SyncBloodRequestLifecycleCommand extends Command
{
    protected $signature = 'darahconnect:sync-request-lifecycle
                            {--facility= : Opsional ID fasilitas kesehatan untuk membatasi sinkronisasi}';

    protected $description = 'Sinkronkan progres pemenuhan BAST pada permohonan darah aktif dan tutup otomatis kasus fulfilled/expired.';

    public function handle(RequestFulfillmentSyncService $syncService): int
    {
        $facilityOption = $this->option('facility');
        $facilityId = $facilityOption !== null && $facilityOption !== '' ? (int) $facilityOption : null;

        $result = $syncService->sweepActiveRequests($facilityId);

        $this->info('Sinkronisasi siklus permohonan darah selesai dijalankan.');
        $this->table(
            ['Metrik Evaluasi', 'Jumlah'],
            [
                ['Permohonan Aktif Dievaluasi', $result['evaluated']],
                ['Diperbarui Parsial (Partial)', $result['updated_partial']],
                ['Ditutup Otomatis — Terpenuhi (Fulfilled)', $result['auto_closed_fulfilled']],
                ['Ditutup Otomatis — Kedaluwarsa (Expired)', $result['auto_closed_expired']],
            ]
        );

        return self::SUCCESS;
    }
}
