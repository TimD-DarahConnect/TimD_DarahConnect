<?php

namespace Tests\Feature\PBI11;

use App\Enums\BloodRequestStatus;
use App\Models\BloodRequestBookmark;
use Tests\Feature\Concerns\InteractsWithAnieTestData;
use Tests\TestCase;

class TC11_BKM_02_Test extends TestCase
{
    use InteractsWithAnieTestData;

    /**
     * TC11_BKM_02: Penghapusan bookmark, proteksi peran non-pendonor (403), dan penolakan kasus non-aktif.
     */
    public function test_TC11_BKM_02_unbookmark_proteksi_non_pendonor_dan_penolakan_kasus_non_aktif(): void
    {
        $activeRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-BKM02',
        ]);

        $this->get(route('discovery.bookmarks'))->assertRedirect(route('auth.login'));
        $this->actingAs($this->hospitalStaff)->get(route('discovery.bookmarks'))->assertForbidden();
        $this->actingAs($this->hospitalStaff)
            ->postJson(route('discovery.bookmark.toggle', $activeRequest))
            ->assertForbidden();

        BloodRequestBookmark::create([
            'user_id' => $this->donorUser->id,
            'blood_request_id' => $activeRequest->id,
        ]);

        $this->actingAs($this->donorUser)
            ->postJson(route('discovery.bookmark.toggle', $activeRequest))
            ->assertOk()
            ->assertJson([
                'bookmarked' => false,
                'count' => 0,
            ]);

        $this->assertDatabaseMissing('blood_request_bookmarks', [
            'user_id' => $this->donorUser->id,
            'blood_request_id' => $activeRequest->id,
        ]);

        $fulfilledRequest = $this->createBloodRequest([
            'request_code' => 'DC-REQ-FUL01',
            'status' => BloodRequestStatus::FULFILLED->value,
            'bags_fulfilled' => 2,
        ]);

        $this->actingAs($this->donorUser)
            ->postJson(route('discovery.bookmark.toggle', $fulfilledRequest))
            ->assertStatus(422)
            ->assertJson([
                'message' => 'Hanya permohonan darah aktif yang dapat disimpan.',
            ]);

        $this->assertDatabaseMissing('blood_request_bookmarks', [
            'user_id' => $this->donorUser->id,
            'blood_request_id' => $fulfilledRequest->id,
        ]);
    }
}
