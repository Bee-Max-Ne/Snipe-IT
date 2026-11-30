<?php

namespace Tests\Feature\Checkouts\Api;

use App\Events\CheckoutableCheckedOut;
use App\Models\Asset;
use App\Models\Company;
use App\Models\Location;
use App\Models\Statuslabel;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\MakesWatsonValidationLoud;
use Tests\TestCase;

/**
 * ==============================================================================
 * BỘ KIỂM THỬ API CẤP PHÁT TÀI SẢN (ASSET CHECKOUT FEATURE TEST)
 * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
 * Do: 2312718: Phạm Nguyễn Ngọc Phước (Lead QA - Nhóm 05)
 * Kỹ thuật trọng tâm: K16 Testcontainers (Docker MySQL 8.0.36 Ephemeral Container)
 * 
 * Mục tiêu kiểm thử:
 * Kiểm chứng toàn diện quy trình cấp phát tài sản qua API v1 cho các đối tượng đa hình
 * (User, Location, Asset), xử lý ma trận đa công ty (FMCS), bảo vệ tính toàn vẹn trạng thái
 * (Zero-Mutation), chặn cấp phát cho tài sản hỏng / đã mượn / người đã xóa mềm, và kiểm toán.
 * ==============================================================================
 */
class AssetCheckoutTest extends TestCase
{
    use MakesWatsonValidationLoud;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([CheckoutableCheckedOut::class]);
    }

    /**
     * Kịch bản: Gửi yêu cầu mượn tài sản (Checkout Request) và ghi nhật ký
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     */
    public function test_checkout_request()
    {
        Notification::fake();
        $requestable = Asset::factory()->requestable()->create();
        $nonRequestable = Asset::factory()->nonrequestable()->create();
        /** @var User $requester */
        $requester = User::factory()->create();

        $this->actingAsForApi($requester)
            ->post(route('api.assets.requests.store', $requestable->id))
            ->assertStatusMessageIs('success');

        /** @var User $anotherRequester */
        $anotherRequester = User::factory()->create();
        $this->actingAsForApi($anotherRequester)
            ->post(route('api.assets.requests.store', $nonRequestable->id))
            ->assertStatusMessageIs('error');

        // The counter increment on requests_counter used to fire a
        // redundant `update` log alongside `requested`; the
        // AssetObserver's same_requests_counter gate now suppresses
        // it (matching how it already suppresses the sibling
        // `update` log on checkout/checkin counter bumps).
        $this->assertHasTheseActionLogs($requestable, ['create', 'requested']);

    }

    /**
     * Kịch bản: Cấp phát tài sản yêu cầu quyền hạn Policy phù hợp (assets.checkout)
     * Phân vùng: Phân vùng 1 — Quyền hạn Cấp phát
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checking_out_asset_requires_correct_permission
     * Loại kiểm thử: Security & Authorization (403 Forbidden)
     */
    public function test_checking_out_asset_requires_correct_permission()
    {
        /** @var User $user */
        $user = User::factory()->create();

        $this->actingAsForApi($user)
            ->postJson(route('api.asset.checkout', Asset::factory()->create()), [
                'checkout_to_type' => 'user',
                'assigned_user' => User::factory()->create()->id,
            ])
            ->assertForbidden();
    }

    /**
     * Kịch bản: Không thể cấp phát tài sản không tồn tại trong hệ thống qua API
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_non_existent_asset_cannot_be_checked_out
     * Loại kiểm thử: Negative Testing / Boundary
     */
    public function test_non_existent_asset_cannot_be_checked_out()
    {
        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', 1000), [
                'checkout_to_type' => 'user',
                'assigned_user' => User::factory()->create()->id,
            ])
            ->assertStatusMessageIs('error');
    }

    /**
     * Kịch bản: Từ chối cấp phát tài sản khi tài sản đang ở trạng thái không khả dụng (đã mượn)
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_not_available_for_checkout_cannot_be_checked_out
     * Loại kiểm thử: Negative Testing / State Conflict Prevention
     */
    public function test_asset_not_available_for_checkout_cannot_be_checked_out()
    {
        $assetAlreadyCheckedOut = Asset::factory()->assignedToUser()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $assetAlreadyCheckedOut), [
                'checkout_to_type' => 'user',
                'assigned_user' => User::factory()->create()->id,
            ])
            ->assertStatusMessageIs('error');
    }

    /**
     * Kịch bản: Từ chối cấp phát tài sản cho chính bản thân tài sản đó (tránh vòng lặp phụ thuộc)
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_cannot_be_checked_out_to_itself
     * Loại kiểm thử: Negative Testing / Self-referencing Prevention
     */
    public function test_asset_cannot_be_checked_out_to_itself()
    {
        $asset = Asset::factory()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'asset',
                'assigned_asset' => $asset->id,
            ])
            ->assertStatusMessageIs('error');
    }

    /**
     * Kịch bản: Xác thực tham số đầu vào khi cấp phát tài sản (thiếu payload yêu cầu)
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_validation_when_checking_out_asset
     * Loại kiểm thử: Validation / Negative Testing
     */
    public function test_validation_when_checking_out_asset()
    {
        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', Asset::factory()->create()), [])
            ->assertStatusMessageIs('error');

        Event::assertNotDispatched(CheckoutableCheckedOut::class);
    }

    /**
     * Kịch bản: Hệ thống tự động suy luận đối tượng nhận là User khi bỏ qua checkout_to_type
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_checkout_infers_user_target_when_checkout_to_type_omitted
     * Loại kiểm thử: Functional / Implicit Parameter Inference
     */
    public function test_asset_checkout_infers_user_target_when_checkout_to_type_omitted()
    {
        $asset = Asset::factory()->create();
        $user = User::factory()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'assigned_user' => $user->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertTrue($asset->assignedTo()->is($user));
    }

    /**
     * TC-CO-02: LUỒNG TÍCH HỢP KHÉP KÍN TOÀN TRÌNH (CHECKOUT ➔ CHECKIN)
     * Phân vùng: Phân vùng 1 — Integration Smoke Test
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_out_and_checked_back_in_through_api
     * Loại kiểm thử: End-to-End Integration Testing
     */
    public function test_asset_can_be_checked_out_and_checked_back_in_through_api()
    {
        $warehouseLocation = Location::factory()->create();
        $asset = Asset::factory()->create([
            'rtd_location_id' => $warehouseLocation->id,
            'location_id' => $warehouseLocation->id,
        ]);
        $assignedUser = User::factory()->create();
        $actor = User::factory()->checkoutAssets()->checkinAssets()->create();

        // 1. Checkout tài sản cho assignedUser
        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $assignedUser->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertTrue($asset->assignedTo()->is($assignedUser));
        $this->assertEquals(1, $asset->checkout_counter);

        // 2. Checkin thu hồi tài sản về kho ban đầu
        $this->postJson(route('api.asset.checkin', $asset))
            ->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertNull($asset->assigned_to);
        $this->assertNull($asset->assigned_type);
        $this->assertEquals(1, $asset->checkin_counter);
        $this->assertNotNull($asset->last_checkout);
        $this->assertNotNull($asset->last_checkin);
        $this->assertEquals($warehouseLocation->id, $asset->location_id);
    }

    /**
     * Kịch bản: Hệ thống tự động suy luận đối tượng nhận là Asset khi bỏ qua checkout_to_type
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_checkout_infers_asset_target_when_checkout_to_type_omitted
     * Loại kiểm thử: Functional / Implicit Parameter Inference
     */
    public function test_asset_checkout_infers_asset_target_when_checkout_to_type_omitted()
    {
        $asset = Asset::factory()->create();
        $target = Asset::factory()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'assigned_asset' => $target->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertTrue($asset->assignedTo()->is($target));
    }

    /**
     * Kịch bản: Hệ thống tự động suy luận đối tượng nhận là Location khi bỏ qua checkout_to_type
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_checkout_infers_location_target_when_checkout_to_type_omitted
     * Loại kiểm thử: Functional / Implicit Parameter Inference
     */
    public function test_asset_checkout_infers_location_target_when_checkout_to_type_omitted()
    {
        $asset = Asset::factory()->create();
        $location = Location::factory()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'assigned_location' => $location->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertTrue($asset->assignedTo()->is($location));
    }

    /**
     * Kịch bản: Từ chối cấp phát khi truyền đồng thời nhiều đối tượng nhận (User và Location)
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_checkout_rejects_multiple_target_fields
     * Loại kiểm thử: Negative Testing / Mutually Exclusive Validation
     */
    public function test_asset_checkout_rejects_multiple_target_fields()
    {
        $asset = Asset::factory()->create();
        $user = User::factory()->create();
        $location = Location::factory()->create();

        $response = $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'assigned_user' => $user->id,
                'assigned_location' => $location->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error');

        $this->assertArrayHasKey('assigned_user', $response->json('messages'));

        $asset->refresh();
        $this->assertNull($asset->assigned_to);
        $this->assertNull($asset->assigned_type);
    }

    /**
     * Kịch bản: Chặn cấp phát xuyên công ty khi bật hỗ trợ đầy đủ đa công ty (Strict FMCS)
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_cannot_checkout_across_companies_when_full_company_support_enabled
     * Loại kiểm thử: Security & Data Isolation Testing
     */
    public function test_cannot_checkout_across_companies_when_full_company_support_enabled()
    {
        $this->settings->enableMultipleFullCompanySupport();

        [$companyA, $companyB] = Company::factory()->count(2)->create();

        $actorInCompanyA = User::factory()->checkoutAssets()->forCompany($companyA)->create();
        $assetInCompanyA = Asset::factory()->for($companyA)->create();
        $userInCompanyB = User::factory()->forCompany($companyB)->create();

        $this->actingAsForApi($actorInCompanyA)
            ->postJson(route('api.asset.checkout', $assetInCompanyA), [
                'checkout_to_type' => 'user',
                'assigned_user' => $userInCompanyB->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre(trans('general.error_user_company'));

        $assetInCompanyA->refresh();

        $this->assertNull($assetInCompanyA->assigned_to);
        $this->assertNull($assetInCompanyA->assigned_type);
        $this->assertEquals(0, $assetInCompanyA->checkout_counter);

        $this->assertDatabaseMissing('action_logs', [
            'created_by' => $actorInCompanyA->id,
            'action_type' => 'checkout',
            'target_type' => User::class,
            'target_id' => $userInCompanyB->id,
            'item_type' => Asset::class,
            'item_id' => $assetInCompanyA->id,
        ]);
    }

    /**
     * Kịch bản: Chặn cấp phát qua mã thẻ tài sản (bytag) xuyên công ty trong môi trường FMCS
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_by_tag_cannot_checkout_across_companies_when_full_company_support_enabled
     * Loại kiểm thử: Security & Data Isolation Testing
     */
    public function test_checkout_by_tag_cannot_checkout_across_companies_when_full_company_support_enabled()
    {
        $this->settings->enableMultipleFullCompanySupport();

        [$companyA, $companyB] = Company::factory()->count(2)->create();

        $actorInCompanyA = User::factory()->checkoutAssets()->forCompany($companyA)->create();
        $assetInCompanyA = Asset::factory()->for($companyA)->create();
        $userInCompanyB = User::factory()->forCompany($companyB)->create();

        $this->actingAsForApi($actorInCompanyA)
            ->postJson(route('api.assets.checkout.bytag', $assetInCompanyA->asset_tag), [
                'checkout_to_type' => 'user',
                'assigned_user' => $userInCompanyB->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre(trans('general.error_user_company'));

        $assetInCompanyA->refresh();

        $this->assertNull($assetInCompanyA->assigned_to);
        $this->assertNull($assetInCompanyA->assigned_type);
        $this->assertEquals(0, $assetInCompanyA->checkout_counter);

        $this->assertDatabaseMissing('action_logs', [
            'created_by' => $actorInCompanyA->id,
            'action_type' => 'checkout',
            'target_type' => User::class,
            'target_id' => $userInCompanyB->id,
            'item_type' => Asset::class,
            'item_id' => $assetInCompanyA->id,
        ]);
    }

    /**
     * DataProvider cung cấp ma trận dữ liệu đối tượng nhận đa hình (User, Asset, Location)
     * Phân vùng: Phân vùng 1 — Data Provider
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: checkoutTargets
     */
    public static function checkoutTargets(): array
    {
        return [
            'Checkout to User' => [
                function () {
                    $userLocation = Location::factory()->create();
                    $user = User::factory()->for($userLocation)->create();

                    return [
                        'checkout_type' => 'user',
                        'target' => $user,
                        'expected_location' => $userLocation,
                    ];
                },
            ],
            'Checkout to User without location set' => [
                function () {
                    $userLocation = Location::factory()->create();
                    $user = User::factory()->for($userLocation)->create(['location_id' => null]);

                    return [
                        'checkout_type' => 'user',
                        'target' => $user,
                        'expected_location' => null,
                    ];
                },
            ],
            'Checkout to Asset with location set' => [
                function () {
                    $rtdLocation = Location::factory()->create();
                    $location = Location::factory()->create();
                    $asset = Asset::factory()->for($location)->for($rtdLocation, 'defaultLoc')->create();

                    return [
                        'checkout_type' => 'asset',
                        'target' => $asset,
                        'expected_location' => $location,
                    ];
                },
            ],
            'Checkout to Asset without location set' => [
                function () {
                    $rtdLocation = Location::factory()->create();
                    $asset = Asset::factory()->for($rtdLocation, 'defaultLoc')->create(['location_id' => null]);

                    return [
                        'checkout_type' => 'asset',
                        'target' => $asset,
                        'expected_location' => null,
                    ];
                },
            ],
            'Checkout to Location' => [
                function () {
                    $location = Location::factory()->create();

                    return [
                        'checkout_type' => 'location',
                        'target' => $location,
                        'expected_location' => $location,
                    ];
                },
            ],
        ];
    }

    /**
     * TC-CO-01A: KIỂM THỬ MA TRẬN CẤP PHÁT CHO MỌI ĐỐI TƯỢNG ĐA HÌNH VỚI ĐỦ TRƯỜNG DỮ LIỆU
     * Phân vùng: Phân vùng 1 — Data-Driven Testing
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_out
     * Loại kiểm thử: Data-Driven / Polymorphic Target Testing
     */
    #[DataProvider('checkoutTargets')]
    public function test_asset_can_be_checked_out(callable $data)
    {
        ['checkout_type' => $type, 'target' => $target, 'expected_location' => $expectedLocation] = $data();

        $newStatus = Statuslabel::factory()->readyToDeploy()->create();
        $asset = Asset::factory()->forLocation()->create();
        $admin = User::factory()->checkoutAssets()->create();

        $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => $type,
                'assigned_'.$type => $target->id,
                'status_id' => $newStatus->id,
                'checkout_at' => '2024-04-01',
                'expected_checkin' => '2024-04-08',
                'name' => 'Changed Name',
                'note' => 'Here is a cool note!',
            ])
            ->assertOk();

        $asset->refresh();
        $this->assertTrue($asset->assignedTo()->is($target));
        $this->assertEquals('Changed Name', $asset->name);
        $this->assertTrue($asset->status->is($newStatus));
        $this->assertEquals('2024-04-01 00:00:00', $asset->last_checkout);
        $this->assertEquals('2024-04-08 00:00:00', (string) $asset->expected_checkin);

        $expectedLocation
            ? $this->assertTrue($asset->location->is($expectedLocation))
            : $this->assertNull($asset->location);

        Event::assertDispatched(CheckoutableCheckedOut::class, 1);
        Event::assertDispatched(function (CheckoutableCheckedOut $event) use ($admin, $asset, $target) {
            $this->assertTrue($event->checkoutable->is($asset));
            $this->assertTrue($event->checkedOutTo->is($target));
            $this->assertTrue($event->checkedOutBy->is($admin));
            $this->assertEquals('Here is a cool note!', $event->note);

            return true;
        });
    }

    /**
     * Kịch bản: Cấp phát thành công cho người dùng thuộc cùng công ty thông qua bảng liên kết pivot
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_out_to_user_in_same_company_via_pivot_when_fmcs_enabled
     * Loại kiểm thử: Functional / Multi-company Permission
     */
    public function test_asset_can_be_checked_out_to_user_in_same_company_via_pivot_when_fmcs_enabled()
    {
        // Regression: company check used to compare asset company_id to user's primary company_id only.
        // Users assigned to multiple companies via the pivot table must be able to receive assets
        // from any of their companies — not just their first/primary one.
        $this->settings->enableMultipleFullCompanySupport();

        [$companyA, $companyB, $companyC] = Company::factory()->count(3)->create();

        // Actor is in companyC (same as the asset) so FMCS scoping lets them see and checkout it.
        $actor = User::factory()->checkoutAssets()->forCompany($companyC)->create();
        $assetInCompanyC = Asset::factory()->for($companyC)->create();

        // Target user's primary company is A, but they also belong to C via pivot.
        $target = User::factory()->forCompany($companyA)->create();
        $target->companies()->sync([$companyA->id, $companyB->id, $companyC->id]);

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkout', $assetInCompanyC), [
                'checkout_to_type' => 'user',
                'assigned_user' => $target->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $assetInCompanyC->refresh();
        $this->assertEquals($target->id, $assetInCompanyC->assigned_to);
    }

    /**
     * Kịch bản: Từ chối cấp phát cho người dùng không thuộc công ty sở hữu tài sản khi bật FMCS
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_cannot_be_checked_out_to_user_whose_companies_exclude_asset_company_when_fmcs_enabled
     * Loại kiểm thử: Security / Tenant Isolation
     */
    public function test_asset_cannot_be_checked_out_to_user_whose_companies_exclude_asset_company_when_fmcs_enabled()
    {
        $this->settings->enableMultipleFullCompanySupport();

        [$companyA, $companyB, $companyC] = Company::factory()->count(3)->create();

        // Actor is in companyC (same as the asset).
        $actor = User::factory()->checkoutAssets()->forCompany($companyC)->create();
        $assetInCompanyC = Asset::factory()->for($companyC)->create();

        // Target belongs to A and B — not C. Checkout to them should be blocked.
        $target = User::factory()->forCompany($companyA)->create();
        $target->companies()->sync([$companyA->id, $companyB->id]);

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkout', $assetInCompanyC), [
                'checkout_to_type' => 'user',
                'assigned_user' => $target->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre(trans('general.error_user_company'));

        $assetInCompanyC->refresh();
        $this->assertNull($assetInCompanyC->assigned_to);
    }

    /**
     * Kịch bản: Cho phép cấp phát tài sản cho người dùng tự do (không thuộc công ty nào) ở chế độ Floater
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_out_to_user_with_no_company_when_fmcs_enabled
     * Loại kiểm thử: Business Logic / Floater Mode
     */
    public function test_asset_can_be_checked_out_to_user_with_no_company_when_fmcs_enabled()
    {
        // In floater mode, users with no company associations can receive items from any company.
        $this->settings->enableFloaterMode();

        $company = Company::factory()->create();
        // Actor is in the same company as the asset.
        $actor = User::factory()->checkoutAssets()->forCompany($company)->create();
        $assetInCompany = Asset::factory()->for($company)->create();

        $target = User::factory()->withoutCompany()->create();
        $target->companies()->sync([]);

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkout', $assetInCompany), [
                'checkout_to_type' => 'user',
                'assigned_user' => $target->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $assetInCompany->refresh();
        $this->assertEquals($target->id, $assetInCompany->assigned_to);
    }

    /**
     * Kịch bản: Kiểm tra ghế bản quyền phần mềm được gán tự động khi cấp phát tài sản
     * Phân vùng: Phân vùng 1 — Module API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_license_seats_are_assigned_to_user_upon_checkout
     * Loại kiểm thử: Feature Incomplete / Placeholder
     */
    public function test_license_seats_are_assigned_to_user_upon_checkout()
    {
        $this->markTestIncomplete('This is not implemented');
    }

    /**
     * Kịch bản: Tự động điền ngày hiện tại cho last_checkout nếu request không truyền lên
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_last_checkout_uses_current_date_if_not_provided
     * Loại kiểm thử: Functional / Default Timestamp Inference
     */
    public function test_last_checkout_uses_current_date_if_not_provided()
    {
        $asset = Asset::factory()->create(['last_checkout' => now()->subMonth()]);

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => User::factory()->create()->id,
            ]);

        $asset->refresh();

        $this->assertTrue((int) Carbon::parse($asset->last_checkout)->diffInSeconds(now(), true) < 2);
    }

    /**
     * Kịch bản: Cập nhật cờ có thể mượn (requestable) của tài sản khi truyền tham số trong API checkout
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_api_checkout_can_update_requestable_when_field_is_passed
     * Loại kiểm thử: Functional / State Transition
     */
    public function test_api_checkout_can_update_requestable_when_field_is_passed()
    {
        $asset = Asset::factory()->create(['requestable' => 1]);
        $targetUser = User::factory()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
                'requestable' => 0,
            ])
            ->assertStatusMessageIs('success');

        $this->assertFalse((bool) $asset->fresh()->requestable);
    }

    /**
     * Kịch bản: Giữ nguyên cờ requestable của tài sản khi không truyền tham số trong request checkout
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_api_checkout_leaves_requestable_unchanged_when_field_is_omitted
     * Loại kiểm thử: Functional / Invariant State Preservation
     */
    public function test_api_checkout_leaves_requestable_unchanged_when_field_is_omitted()
    {
        $asset = Asset::factory()->create(['requestable' => 1]);
        $targetUser = User::factory()->create();

        $this->actingAsForApi(User::factory()->checkoutAssets()->create())
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
            ])
            ->assertStatusMessageIs('success');

        $this->assertTrue((bool) $asset->fresh()->requestable);
    }

    /**
     * Kịch bản: Chặn cấp phát tài sản không thuộc công ty nào cho người dùng có công ty trong chế độ Strict FMCS
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_null_company_asset_cannot_be_checked_out_to_companied_user_when_fmcs_enabled_without_floater
     * Loại kiểm thử: Security / Boundary Enforcement
     */
    public function test_null_company_asset_cannot_be_checked_out_to_companied_user_when_fmcs_enabled_without_floater()
    {
        $this->settings->enableMultipleFullCompanySupport();
        $this->settings->disableFloaterMode();

        $company = Company::factory()->create();
        $actor = User::factory()->superuser()->create();
        $nullCompanyAsset = Asset::factory()->create(['company_id' => null]);
        $companiedUser = User::factory()->forCompany($company)->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkout', $nullCompanyAsset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $companiedUser->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre(trans('general.error_user_company'));

        $this->assertNull($nullCompanyAsset->fresh()->assigned_to);
    }

    /**
     * Kịch bản: Cho phép cấp phát tài sản null-company cho người dùng có công ty khi bật Floater Mode
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_null_company_asset_can_be_checked_out_to_companied_user_when_floater_enabled
     * Loại kiểm thử: Business Logic / Floater Mode
     */
    public function test_null_company_asset_can_be_checked_out_to_companied_user_when_floater_enabled()
    {
        $this->settings->enableFloaterMode();

        $company = Company::factory()->create();
        $actor = User::factory()->superuser()->create();
        $nullCompanyAsset = Asset::factory()->create(['company_id' => null]);
        $companiedUser = User::factory()->forCompany($company)->create();

        $this->actingAsForApi($actor)
            ->postJson(route('api.asset.checkout', $nullCompanyAsset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $companiedUser->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertEquals($companiedUser->id, $nullCompanyAsset->fresh()->assigned_to);
    }

    /**
     * Kịch bản: Actor có pivot rỗng không thể cấp phát tài sản null-company cho user có công ty (Vá lỗ hổng GHSA-6hxf-hqrc-wfrp)
     * Phân vùng: Phân vùng 1 — Multi-company FMCS / Security Hardening
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_empty_pivot_actor_cannot_check_out_null_company_asset_to_companied_user_under_strict_fmcs
     * Loại kiểm thử: Regression Testing / Security Fix (GHSA-6hxf-hqrc-wfrp)
     */
    public function test_empty_pivot_actor_cannot_check_out_null_company_asset_to_companied_user_under_strict_fmcs()
    {
        $this->settings->enableMultipleFullCompanySupport();
        $this->settings->disableFloaterMode();

        $company = Company::factory()->create();
        $nullCompanyAsset = Asset::factory()->create(['company_id' => null]);
        $companiedTarget = $company->users()->save(User::factory()->create());
        $emptyPivotActor = User::factory()->checkoutAssets()->create();
        $emptyPivotActor->companies()->sync([]);

        $this->actingAsForApi($emptyPivotActor)
            ->postJson(route('api.asset.checkout', $nullCompanyAsset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $companiedTarget->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error');

        $this->assertNull(
            $nullCompanyAsset->fresh()->assigned_to,
            'Strict FMCS must reject a null-company asset being checked out to a companied user by an empty-pivot actor.'
        );

        Event::assertNotDispatched(CheckoutableCheckedOut::class);
    }

    /**
     * Kịch bản: Actor có pivot rỗng được phép cấp phát tài sản null-company cho target có pivot rỗng
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_empty_pivot_actor_can_check_out_null_company_asset_to_empty_pivot_user_under_strict_fmcs
     * Loại kiểm thử: Positive Control / Namespace Permission
     */
    public function test_empty_pivot_actor_can_check_out_null_company_asset_to_empty_pivot_user_under_strict_fmcs()
    {
        // Positive control for the fix. The "both pivot-less" case is the
        // null pseudo-company namespace and stays legitimately allowed.
        $this->settings->enableMultipleFullCompanySupport();
        $this->settings->disableFloaterMode();

        $nullCompanyAsset = Asset::factory()->create(['company_id' => null]);
        $emptyPivotTarget = User::factory()->create();
        $emptyPivotTarget->companies()->sync([]);
        $emptyPivotActor = User::factory()->checkoutAssets()->create();
        $emptyPivotActor->companies()->sync([]);

        $this->actingAsForApi($emptyPivotActor)
            ->postJson(route('api.asset.checkout', $nullCompanyAsset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $emptyPivotTarget->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertEquals($emptyPivotTarget->id, $nullCompanyAsset->fresh()->assigned_to);
    }

    /**
     * Kịch bản: Actor có pivot rỗng được phép cấp phát tài sản null-company cho user có công ty khi bật Floater Mode
     * Phân vùng: Phân vùng 1 — Multi-company FMCS
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_empty_pivot_actor_can_check_out_null_company_asset_to_companied_user_under_floater_mode
     * Loại kiểm thử: Positive Testing / Floater Mode
     */
    public function test_empty_pivot_actor_can_check_out_null_company_asset_to_companied_user_under_floater_mode()
    {
        // Floater mode is the setting that legitimately opens null-company
        // items to companied users. The fix must not accidentally block this.
        $this->settings->enableFloaterMode();

        $company = Company::factory()->create();
        $nullCompanyAsset = Asset::factory()->create(['company_id' => null]);
        $companiedTarget = $company->users()->save(User::factory()->create());
        $emptyPivotActor = User::factory()->checkoutAssets()->create();
        $emptyPivotActor->companies()->sync([]);

        $this->actingAsForApi($emptyPivotActor)
            ->postJson(route('api.asset.checkout', $nullCompanyAsset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $companiedTarget->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('success');

        $this->assertEquals($companiedTarget->id, $nullCompanyAsset->fresh()->assigned_to);
    }

    /**
     * TC-CO-06: CHẶN CẤP PHÁT TÀI SẢN ĐANG ĐƯỢC MƯỢN BỞI NGƯỜI KHÁC MÀ CHƯA CHECKIN
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_fails_if_asset_already_checked_out
     * Loại kiểm thử: Negative Testing / State Conflict Prevention
     */
    public function test_checkout_fails_if_asset_already_checked_out(): void
    {
        $initialUser = User::factory()->create();
        $targetUser = User::factory()->create();
        $asset = Asset::factory()->assignedToUser($initialUser)->create();

        $admin = User::factory()->checkoutAssets()->create();

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre(trans('admin/hardware/message.checkout.not_available'));

        $asset->refresh();
        $this->assertEquals($initialUser->id, $asset->assigned_to);
        $this->assertTrue($asset->assignedTo()->is($initialUser));
    }

    /**
     * TC-CO-07: CẤP PHÁT TÀI SẢN TRỰC TIẾP CHO ĐỊA ĐIỂM (LOCATION) THAY VÌ NGƯỜI DÙNG
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_to_location_instead_of_user
     * Loại kiểm thử: Positive Testing / Polymorphic Target
     */
    public function test_checkout_to_location_instead_of_user(): void
    {
        $asset = Asset::factory()->create();
        $targetLocation = Location::factory()->create();
        $admin = User::factory()->checkoutAssets()->create();

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'location',
                'assigned_location' => $targetLocation->id,
                'note' => 'Cấp phát trực tiếp cho địa điểm kho phòng ban',
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertTrue($asset->assignedTo()->is($targetLocation));
        $this->assertEquals(Location::class, $asset->assigned_type);
        $this->assertEquals($targetLocation->id, $asset->assigned_to);
        $this->assertEquals($targetLocation->id, $asset->location_id);
        $this->assertEquals(1, $asset->checkout_counter);
    }

    /**
     * TC-CO-01: CẤP PHÁT TÀI SẢN THÀNH CÔNG CHO NGƯỜI DÙNG QUA API
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_out_through_api
     * Loại kiểm thử: Functional / Positive Testing
     */
    public function test_asset_can_be_checked_out_through_api(): void
    {
        $asset = Asset::factory()->create([
            'assigned_to' => null,
            'assigned_type' => null,
        ]);
        $targetUser = User::factory()->create();
        /** @var User $admin */
        $admin = User::factory()->checkoutAssets()->create();
        $newStatus = Statuslabel::factory()->create(['deployable' => 1]);

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
                'status_id' => $newStatus->id,
                'checkout_at' => '2026-10-11',
                'note' => 'Cấp phát máy làm việc',
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertEquals($targetUser->id, $asset->assigned_to);
        $this->assertTrue($asset->assignedTo()->is($targetUser));
        $this->assertEquals($newStatus->id, $asset->status_id);
        $this->assertEquals(1, $asset->checkout_counter);
        Event::assertDispatched(CheckoutableCheckedOut::class);
    }

    /**
     * TC-CO-03: CHẶN CẤP PHÁT TÀI SẢN KHÔNG Ở TRẠNG THÁI SẴN SÀNG (UNDEPLOYABLE)
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_cannot_be_checked_out_if_not_deployable
     * Loại kiểm thử: Negative Testing / Business Rule Enforcement
     */
    public function test_asset_cannot_be_checked_out_if_not_deployable(): void
    {
        $undeployableStatus = Statuslabel::factory()->create(['deployable' => 0]);
        $asset = Asset::factory()->create(['status_id' => $undeployableStatus->id]);
        $targetUser = User::factory()->create();
        /** @var User $admin */
        $admin = User::factory()->checkoutAssets()->create();

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre(trans('admin/hardware/message.checkout.not_available'));

        $asset->refresh();
        $this->assertNull($asset->assigned_to);
        $this->assertNull($asset->assigned_type);
        $this->assertEquals(0, $asset->checkout_counter);
    }

    /**
     * TC-CO-08: TARGET USER KHÔNG HỢP LỆ KHÔNG LÀM BIẾN DỊ DỮ LIỆU TÀI SẢN (ZERO-MUTATION)
     * Phân vùng: Phân vùng 1 — API Checkout
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_invalid_checkout_target_does_not_mutate_asset_or_create_checkout_log
     * Loại kiểm thử: Negative / Data Integrity & Zero-Mutation
     */
    public function test_invalid_checkout_target_does_not_mutate_asset_or_create_checkout_log(): void
    {
        $asset = Asset::factory()->create();
        $originalLocationId = $asset->location_id;
        $originalStatusId = $asset->status_id;
        $admin = User::factory()->checkoutAssets()->create();

        $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => 999999,
                'status_id' => Statuslabel::factory()->create(['deployable' => 1])->id,
            ])
            ->assertOk()
            ->assertStatusMessageIs('error');

        $asset->refresh();
        $this->assertNull($asset->assigned_to);
        $this->assertNull($asset->assigned_type);
        $this->assertEquals($originalLocationId, $asset->location_id);
        $this->assertEquals($originalStatusId, $asset->status_id);
        $this->assertEquals(0, $asset->checkout_counter);
        $this->assertDatabaseMissing('action_logs', [
            'item_type' => Asset::class,
            'item_id' => $asset->id,
            'action_type' => 'checkout',
        ]);
        Event::assertNotDispatched(CheckoutableCheckedOut::class);
    }

    /**
     * TC-CO-04: CHỐT CHẶN BẢO MẬT KHI THIẾU BEARER TOKEN OAUTH PASSPORT (SECURITY GATE 401)
     * Phân vùng: Phân vùng 1 — Security & Authentication Gate
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_fails_without_oauth_passport_token
     * Loại kiểm thử: Security & Authentication Testing (401 Unauthorized)
     */
    public function test_checkout_fails_without_oauth_passport_token(): void
    {
        $asset = Asset::factory()->create();
        $targetUser = User::factory()->create();

        // Gửi trực tiếp request không qua actingAsForApi (không có Bearer Token)
        $response = $this->postJson(route('api.asset.checkout', $asset), [
            'checkout_to_type' => 'user',
            'assigned_user' => $targetUser->id,
        ]);

        $response->assertUnauthorized();
    }

    /**
     * TC-CO-05: KIỂM TRA GỬI YÊU CẦU MƯỢN TÀI SẢN (CHECKOUT REQUEST)
     * Phân vùng: Phân vùng 1 — Workflow Testing
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_request_is_logged_for_requestable_and_rejected_for_non_requestable
     * Loại kiểm thử: Business Workflow
     */
    public function test_checkout_request_is_logged_for_requestable_and_rejected_for_non_requestable(): void
    {
        Notification::fake();
        $requestableAsset = Asset::factory()->requestable()->create();
        $nonRequestableAsset = Asset::factory()->nonrequestable()->create();
        /** @var User $requester */
        $requester = User::factory()->create();

        // 1. Gửi yêu cầu mượn trên tài sản requestable
        $this->actingAsForApi($requester)
            ->post(route('api.assets.requests.store', $requestableAsset->id))
            ->assertStatusMessageIs('success');

        // Ghi vết requested trong nhật ký kiểm toán
        $this->assertHasTheseActionLogs($requestableAsset, ['create', 'requested']);

        // 2. Chặn yêu cầu mượn trên tài sản non-requestable
        /** @var User $anotherRequester */
        $anotherRequester = User::factory()->create();
        $this->actingAsForApi($anotherRequester)
            ->post(route('api.assets.requests.store', $nonRequestableAsset->id))
            ->assertStatusMessageIs('error');
    }

    /**
     * TC-CO-09: CẤP PHÁT TÀI SẢN QUA MÃ THẺ TÀI SẢN (CHECKOUT BY ASSET TAG)
     * Phân vùng: Phân vùng 1 — Alternative Identifier Route
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_asset_can_be_checked_out_by_tag
     * Endpoint: POST hardware/bytag/{any}/checkout (api.assets.checkout.bytag)
     */
    public function test_asset_can_be_checked_out_by_tag(): void
    {
        $asset = Asset::factory()->create();
        $targetUser = User::factory()->create();
        /** @var User $admin */
        $admin = User::factory()->checkoutAssets()->create();

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.assets.checkout.bytag', $asset->asset_tag), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
                'note' => 'Cấp phát qua mã thẻ tài sản',
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('success');

        $asset->refresh();
        $this->assertEquals($targetUser->id, $asset->assigned_to);
        $this->assertTrue($asset->assignedTo()->is($targetUser));
        $this->assertEquals(1, $asset->checkout_counter);
        Event::assertDispatched(CheckoutableCheckedOut::class);
    }

    /**
     * TC-CO-09B: TỪ CHỐI CHECKOUT BY TAG KHI MÃ THẺ KHÔNG TỒN TẠI
     * Phân vùng: Phân vùng 1 — Negative Boundary
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_by_tag_fails_when_asset_tag_not_found
     */
    public function test_checkout_by_tag_fails_when_asset_tag_not_found(): void
    {
        $admin = User::factory()->checkoutAssets()->create();
        $targetUser = User::factory()->create();

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.assets.checkout.bytag', 'NON_EXISTENT_TAG_99999'), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('error')
            ->assertMessagesAre('Asset not found');

        Event::assertNotDispatched(CheckoutableCheckedOut::class);
    }

    /**
     * TC-CO-10: CHẶN CẤP PHÁT TÀI SẢN CHO ĐỐI TƯỢNG ĐÃ BỊ XÓA MỀM (SOFT-DELETED TARGET REJECTION)
     * Phân vùng: Phân vùng 1 — Data Integrity & Zero-Mutation
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: test_checkout_fails_when_target_user_is_soft_deleted
     * Mục tiêu nghiệp vụ: Tránh gán tài sản cho nhân sự đã nghỉ việc (bị xóa mềm trong hệ thống).
     */
    public function test_checkout_fails_when_target_user_is_soft_deleted(): void
    {
        $asset = Asset::factory()->create();
        $originalLocationId = $asset->location_id;
        $originalStatusId = $asset->status_id;

        $targetUser = User::factory()->create();
        $targetUser->delete(); // Soft delete nhân viên này

        $this->assertSoftDeleted('users', ['id' => $targetUser->id]);

        /** @var User $admin */
        $admin = User::factory()->checkoutAssets()->create();

        $response = $this->actingAsForApi($admin)
            ->postJson(route('api.asset.checkout', $asset), [
                'checkout_to_type' => 'user',
                'assigned_user' => $targetUser->id,
            ]);

        $response->assertOk()
            ->assertStatusMessageIs('error');

        // Đảm bảo nguyên tắc Zero-Mutation: không làm biến dị tài sản
        $asset->refresh();
        $this->assertNull($asset->assigned_to);
        $this->assertNull($asset->assigned_type);
        $this->assertEquals($originalLocationId, $asset->location_id);
        $this->assertEquals($originalStatusId, $asset->status_id);
        $this->assertEquals(0, $asset->checkout_counter);

        // Không sinh log cấp phát và không phát event
        $this->assertDatabaseMissing('action_logs', [
            'item_type' => Asset::class,
            'item_id' => $asset->id,
            'action_type' => 'checkout',
        ]);
        Event::assertNotDispatched(CheckoutableCheckedOut::class);
    }
}
