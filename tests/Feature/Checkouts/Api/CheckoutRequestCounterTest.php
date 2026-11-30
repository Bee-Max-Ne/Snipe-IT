<?php

namespace Tests\Feature\Checkouts\Api;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * ==============================================================================
 * BỘ KIỂM THỬ BỘ ĐẾM YÊU CẦU MƯỢN TÀI SẢN (CHECKOUT REQUEST COUNTER TEST)
 * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
 * Do: 2312718: Phạm Nguyễn Ngọc Phước (Lead QA - Nhóm 05)
 * Kỹ thuật trọng tâm: K16 Testcontainers (Docker MySQL 8.0.36 Ephemeral Container)
 * 
 * Mục tiêu kiểm thử:
 * Kiểm chứng tính toàn vẹn của bộ đếm requests_counter khi tạo và hủy yêu cầu mượn,
 * ngăn ngừa lỗi âm bộ đếm hoặc tăng trùng lặp khi gửi request liên tiếp.
 * ==============================================================================
 */
class CheckoutRequestCounterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    /**
     * Kịch bản: Hủy yêu cầu khi không có yêu cầu nào đang hoạt động trả về 404 và không làm âm bộ đếm
     * Phân vùng: Phân vùng 1 — Counter Integrity Guard
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_cancel_without_active_request_returns_404_and_does_not_touch_counter
     * Loại kiểm thử: Negative Boundary / Counter Underflow Prevention
     */
    public function test_cancel_without_active_request_returns_404_and_does_not_touch_counter()
    {
        // Reg-test for the cancel-request counter drift: hitting the cancel
        // endpoint when the caller has no active CheckoutRequest used to
        // unconditionally decrement requests_counter, which drove the
        // counter negative and misrepresented pending admin work.
        $asset = Asset::factory()->requestable()->create(['requests_counter' => 0]);
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAsForApi($user)
            ->postJson(route('api.assets.requests.destroy', $asset))
            ->assertStatus(404)
            ->assertStatusMessageIs('error');

        $this->assertEquals(0, $asset->fresh()->requests_counter);
    }

    /**
     * Kịch bản: Yêu cầu mượn trùng lặp trả về 409 Conflict và chỉ tăng bộ đếm đúng một lần
     * Phân vùng: Phân vùng 1 — Idempotency & Counter Drift Prevention
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_duplicate_active_request_returns_409_and_increments_counter_only_once
     * Loại kiểm thử: Concurrency / Duplicate Prevention (409 Conflict)
     */
    public function test_duplicate_active_request_returns_409_and_increments_counter_only_once()
    {
        // Reg-test for duplicate-active-request counter drift: a second
        // POST from the same caller used to add a second CheckoutRequest
        // row AND bump requests_counter a second time. On cancel only one
        // decrement fired, so the counter and the pending queue drifted
        // apart.
        $asset = Asset::factory()->requestable()->create(['requests_counter' => 0]);
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAsForApi($user)
            ->postJson(route('api.assets.requests.store', $asset))
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->actingAsForApi($user)
            ->postJson(route('api.assets.requests.store', $asset))
            ->assertStatus(409)
            ->assertStatusMessageIs('error');

        $this->assertEquals(1, $asset->fresh()->requests_counter);
        $this->assertEquals(
            1,
            $asset->openRequests()->where('user_id', $user->id)->count(),
            'Second request should not have created a second active CheckoutRequest row.'
        );
    }

    /**
     * Kịch bản: Hủy yêu cầu sau khi đã gửi yêu cầu mượn thành công sẽ giảm bộ đếm chính xác 1 đơn vị
     * Phân vùng: Phân vùng 1 — State & Counter Rollback
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_cancel_after_active_request_decrements_counter_by_exactly_one
     * Loại kiểm thử: Functional / Round-trip Counter Consistency
     */
    public function test_cancel_after_active_request_decrements_counter_by_exactly_one()
    {
        // Companion to the two above: a legitimate request-then-cancel
        // round trip must leave the counter at 0.
        $asset = Asset::factory()->requestable()->create(['requests_counter' => 0]);
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAsForApi($user)
            ->postJson(route('api.assets.requests.store', $asset))
            ->assertOk();

        $this->assertEquals(1, $asset->fresh()->requests_counter);

        $this->actingAsForApi($user)
            ->postJson(route('api.assets.requests.destroy', $asset))
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertEquals(0, $asset->fresh()->requests_counter);
    }

    /**
     * Kịch bản: Hủy yêu cầu hai lần liên tiếp chỉ giảm bộ đếm một lần và không làm âm counter
     * Phân vùng: Phân vùng 1 — Idempotency Testing
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_double_cancel_only_decrements_counter_once
     * Loại kiểm thử: Negative Boundary / Idempotency
     */
    public function test_double_cancel_only_decrements_counter_once()
    {
        // Combined regression: request once, cancel twice. The second
        // cancel must 404 without dragging the counter below zero.
        $asset = Asset::factory()->requestable()->create(['requests_counter' => 0]);
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAsForApi($user)->postJson(route('api.assets.requests.store', $asset))->assertOk();
        $this->actingAsForApi($user)->postJson(route('api.assets.requests.destroy', $asset))->assertOk();
        $this->actingAsForApi($user)
            ->postJson(route('api.assets.requests.destroy', $asset))
            ->assertStatus(404);

        $this->assertEquals(0, $asset->fresh()->requests_counter);
    }
}
