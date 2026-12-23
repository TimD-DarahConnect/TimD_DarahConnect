<?php

namespace Tests\Browser\PBI28;

use App\Enums\BastHandoverStatus;
use App\Enums\UserRole;
use App\Models\CrossmatchTest;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\InteractsWithHandoverDuskData;
use Tests\DuskTestCase;

class TC28_BST_04_Test extends DuskTestCase
{
    use DatabaseTruncation;
    use InteractsWithHandoverDuskData;

    protected bool $seed = true;

    /**
     * TC28_BST_04: Proteksi kepemilikan akses dokumen BAST lintas pemohon (403) & wajib centang konfirmasi penerima.
     */
    public function test_TC28_BST_04_proteksi_kepemilikan_bast_dan_wajib_centang_konfirmasi(): void
    {
        $bdrsStaff = User::where('email', 'bdrs.rshs@darahconnect.id')->firstOrFail();
        $seeker = User::where('email', 'pencari@darahconnect.id')->firstOrFail();
        $readyCrossmatch = CrossmatchTest::where('crossmatch_code', 'DC-XMT-SEED01')->firstOrFail();
        $bast = $this->createAwaitingSignatureBast($readyCrossmatch, $bdrsStaff, $seeker->name);

        $otherSeeker = User::create([
            'name' => 'Pemohon Lain',
            'email' => 'pemohon.lain@darahconnect.id',
            'password' => Hash::make('Password123'),
            'role' => UserRole::PENCARI_DARAH->value,
            'phone' => '081299998888',
            'is_active' => true,
        ]);

        $this->browse(function (Browser $browser) use ($seeker, $otherSeeker, $bast) {
            $browser->loginAs($otherSeeker)
                ->visit("/faskes/handovers/bast/{$bast->id}")
                ->assertSee('403');

            $browser->loginAs($seeker)
                ->visit("/faskes/handovers/bast/{$bast->id}")
                ->script("document.querySelector('form[action*=\"/confirm\"]').noValidate = true;");

            $browser->uncheck('#confirm_receipt')
                ->press('Tanda Tangani & Sahkan BAST')
                ->waitForText('Centang pernyataan konfirmasi penerimaan kantong darah terlebih dahulu.')
                ->assertPathIs("/faskes/handovers/bast/{$bast->id}");
        });

        $this->assertSame(BastHandoverStatus::ISSUED_AWAITING_SIGNATURE, $bast->fresh()->status);
    }
}
