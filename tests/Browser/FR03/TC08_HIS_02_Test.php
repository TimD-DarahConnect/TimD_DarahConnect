<?php

namespace Tests\Browser\FR03;

class TC08_HIS_02_Test extends DuskTestCase
{
    /**
     * TC08_HIS_02: Menguji proteksi akses Riwayat Verifikasi oleh peran non-UDD.
     */
    public function test_TC08_HIS_02_peran_non_udd_ditolak_mengakses_riwayat_verifikasi(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->loginAs($this->donorUser)
                ->visit('/udd/verifications?queue=reviewed')
                ->assertSee('403')
                ->screenshot('TC08_HIS_02');
        });
    }
}
