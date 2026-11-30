<?php

namespace Tests\Feature\Checkins\Api;

use App\Models\Asset;
use App\Models\User;
use Tests\TestCase;

/**
 * ==============================================================================
 * BỘ KIỂM THỬ API THU HỒI TÀI SẢN THEO MÃ THẺ / MÃ VẠCH (ASSET CHECKIN BY TAG TEST)
 * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
 * Do: 2312718: Phạm Nguyễn Ngọc Phước (Lead QA - Nhóm 05)
 * Kỹ thuật trọng tâm: K16 Testcontainers (Docker MySQL 8.0.36 Ephemeral Container)
 * 
 * Mục tiêu kiểm thử:
 * Kiểm chứng toàn diện endpoint thu hồi tài sản theo thẻ tài sản (bytag) phục vụ máy quét
 * mã vạch QuickScan, kiểm soát quyền hạn, xử lý xóa tên, tra cứu theo serial và tương thích ngược.
 * ==============================================================================
 */
class AssetCheckinByTagTest extends TestCase
{
    /**
     * Kịch bản: Thu hồi tài sản theo mã thẻ yêu cầu quyền hạn checkin
     * Phân vùng: Phân vùng 1 — Quyền hạn Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checking_in_asset_by_tag_requires_correct_permission
     * Loại kiểm thử: Security & Authorization (403 Forbidden)
     */
    public function test_checking_in_asset_by_tag_requires_correct_permission()
    {
        $asset = Asset::factory()->assignedToUser()->create();

        /** @var User $actor */
        $actor = User::factory()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), ['asset_tag' => $asset->asset_tag])
            ->assertForbidden();
    }

    /**
     * Kịch bản: Thu hồi thành công tài sản theo mã thẻ tài sản (asset_tag)
     * Phân vùng: Phân vùng 1 — Barcode Scanner QuickScan API
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_in_by_tag
     * Loại kiểm thử: Functional / Positive Testing
     */
    public function test_asset_can_be_checked_in_by_tag()
    {
        $asset = Asset::factory()->assignedToUser()->create();

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), ['asset_tag' => $asset->asset_tag])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertNull($asset->refresh()->assignedTo);
    }

    /**
     * Kịch bản: Báo lỗi khi thu hồi theo mã thẻ không tồn tại trong hệ thống
     * Phân vùng: Phân vùng 1 — Validation
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkin_by_tag_returns_error_for_unknown_tag
     * Loại kiểm thử: Negative Testing / Boundary
     */
    public function test_checkin_by_tag_returns_error_for_unknown_tag()
    {
        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), ['asset_tag' => 'DOES-NOT-EXIST'])
            ->assertOk()
            ->assertStatusMessageIs('error');
    }

    /**
     * Kịch bản: Tên tài sản được xóa khi thu hồi qua mã thẻ nếu truyền cờ clear_name = 1
     * Phân vùng: Phân vùng 1 — Boundary Behavior
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_name_is_cleared_on_checkin_by_tag_when_clear_name_is_set
     * Loại kiểm thử: Functional / Field Update
     */
    public function test_asset_name_is_cleared_on_checkin_by_tag_when_clear_name_is_set()
    {
        $asset = Asset::factory()->assignedToUser()->create(['name' => 'My Asset Name']);

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), [
                'asset_tag' => $asset->asset_tag,
                'clear_name' => '1',
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertNull($asset->refresh()->name);
    }

    /**
     * Kịch bản: Giữ nguyên tên tài sản khi thu hồi qua mã thẻ nếu không truyền cờ clear_name
     * Phân vùng: Phân vùng 1 — Boundary Behavior
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_name_is_not_cleared_on_checkin_by_tag_when_clear_name_is_not_set
     * Loại kiểm thử: Functional / Invariant Preservation
     */
    public function test_asset_name_is_not_cleared_on_checkin_by_tag_when_clear_name_is_not_set()
    {
        $asset = Asset::factory()->assignedToUser()->create(['name' => 'My Asset Name']);

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), ['asset_tag' => $asset->asset_tag])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertEquals('My Asset Name', $asset->refresh()->name);
    }

    // -------------------------------------------------------------------------
    // Body-based checkin_key + checkin_by_field lookup (mirrors the audit path)
    // -------------------------------------------------------------------------

    /**
     * Kịch bản: Thu hồi tài sản theo mã thẻ truyền qua trường checkin_key trong request body
     * Phân vùng: Phân vùng 1 — Barcode Scanner QuickScan API
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_in_by_asset_tag_via_checkin_key
     * Loại kiểm thử: Functional / Alternative Payload Format
     */
    public function test_asset_can_be_checked_in_by_asset_tag_via_checkin_key()
    {
        $asset = Asset::factory()->assignedToUser()->create();

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), [
                'checkin_key' => $asset->asset_tag,
                'checkin_by_field' => 'asset_tag',
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertNull($asset->refresh()->assignedTo);
    }

    /**
     * Kịch bản: Thu hồi tài sản theo số sê-ri khi hệ thống bật chế độ unique_serial = 1
     * Phân vùng: Phân vùng 1 — Barcode Scanner QuickScan API
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_in_by_serial_when_unique_serial_is_enabled
     * Loại kiểm thử: Functional / Serial-based Resolution
     */
    public function test_asset_can_be_checked_in_by_serial_when_unique_serial_is_enabled()
    {
        $this->settings->set(['unique_serial' => '1']);

        $asset = Asset::factory()->assignedToUser()->create(['serial' => 'SN-CHECKIN-BY-SERIAL-1']);

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), [
                'checkin_key' => 'SN-CHECKIN-BY-SERIAL-1',
                'checkin_by_field' => 'serial',
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertNull($asset->refresh()->assignedTo);
    }

    /**
     * Kịch bản: Từ chối thu hồi theo sê-ri khi hệ thống tắt chế độ unique_serial = 0
     * Phân vùng: Phân vùng 1 — Validation & Configuration Guard
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkin_by_serial_is_refused_when_unique_serial_is_disabled
     * Loại kiểm thử: Negative Testing / Configuration Guard
     */
    public function test_checkin_by_serial_is_refused_when_unique_serial_is_disabled()
    {
        // Guard rail: when serial uniqueness is not enforced, serial-based checkin
        // must not resolve (matches the audit-side behavior).
        $this->settings->set(['unique_serial' => '0']);

        $asset = Asset::factory()->assignedToUser()->create(['serial' => 'SN-DISABLED-1']);

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), [
                'checkin_key' => 'SN-DISABLED-1',
                'checkin_by_field' => 'serial',
            ])
            ->assertOk()
            ->assertStatusMessageIs('error');

        // Asset stays assigned because no lookup should have resolved it.
        $this->assertNotNull($asset->refresh()->assignedTo);
    }

    /**
     * Kịch bản: Hỗ trợ tương thích ngược cho trường asset_tag truyền trực tiếp trong body
     * Phân vùng: Phân vùng 1 — Legacy Compatibility
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_legacy_asset_tag_body_field_still_works_for_backward_compat
     * Loại kiểm thử: Regression / Backward Compatibility
     */
    public function test_legacy_asset_tag_body_field_still_works_for_backward_compat()
    {
        // Callers that predate the checkin_key convention (older integrations,
        // the pre-serial quickscan-checkin blade) send `asset_tag` in the body.
        // That path must keep working after the resolver refactor.
        $asset = Asset::factory()->assignedToUser()->create();

        /** @var User $actor */
        $actor = User::factory()->checkinAssets()->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkinbytag'), [
                'asset_tag' => $asset->asset_tag,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertNull($asset->refresh()->assignedTo);
    }
}
