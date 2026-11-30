<?php

namespace App\Observers;

use App\Models\Actionlog;
use App\Models\Asset;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * ==============================================================================
 * BỘ LẮNG NGHE SỰ KIỆN VÒNG ĐỜI TÀI SẢN (ASSET OBSERVER)
 * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
 * Do: 2312718: Phạm Nguyễn Ngọc Phước (Lead QA - Nhóm 05)
 * 
 * Mục tiêu:
 * Đảm bảo tính toàn vẹn dữ liệu (Zero-Mutation), tự động tạo bản ghi action_logs
 * khi tài sản thay đổi trạng thái, đồng bộ OrderItem khi cập nhật giá mua, và chặn
 * việc ghi trùng nhật ký kiểm toán trong quy trình checkout/checkin.
 * ==============================================================================
 */
class AssetObserver
{
    /**
     * [TRỤ CỘT 1 - BÓC TÁCH MÃ NGUỒN TẦNG THẤP & TRỤ CỘT 3 - TOÀN VẸN NHẬT KÝ KIỂM TOÁN ACTION_LOGS]
     * Kịch bản / Chức năng: Lắng nghe sự kiện cập nhật tài sản (updating) và ghi nhật ký kiểm toán action_logs
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: updating(Asset $asset)
     * Nghiệp vụ: Chặn ghi log update trùng lặp khi tăng counter checkout/checkin/requests_counter.
     *
     * @return void
     */
    public function updating(Asset $asset)
    {
        $attributes = $asset->getAttributes();
        $attributesOriginal = $asset->getRawOriginal();
        $same_checkout_counter = false;
        $same_checkin_counter = false;
        $same_requests_counter = false;
        $restoring_or_deleting = false;

        // [TRỤ CỘT 3 - TÍNH TOÀN VẸN DỮ LIỆU]: Ngăn chặn ghi đúp nhật ký khi khôi phục tài sản bị xóa
        if (array_key_exists('deleted_at', $attributes) && array_key_exists('deleted_at', $attributesOriginal)) {
            $restoring_or_deleting = (($attributes['deleted_at'] != $attributesOriginal['deleted_at']));
        }

        if (array_key_exists('checkout_counter', $attributes) && array_key_exists('checkout_counter', $attributesOriginal)) {
            $same_checkout_counter = (($attributes['checkout_counter'] == $attributesOriginal['checkout_counter']));
        }

        if (array_key_exists('checkin_counter', $attributes) && array_key_exists('checkin_counter', $attributesOriginal)) {
            $same_checkin_counter = (($attributes['checkin_counter'] == $attributesOriginal['checkin_counter']));
        }

        // [TRỤ CỘT 1 & TRỤ CỘT 3]: requests_counter tăng/giảm qua CreateCheckoutRequestAction / CancelCheckoutRequestAction.
        // Các action này đã ghi log 'requested' / 'request canceled'; chốt chặn này ngăn việc tăng counter
        // tạo thêm một bản ghi 'update' dư thừa cho cùng một sự kiện (kiểm chứng tại TC-CO-05).
        if (array_key_exists('requests_counter', $attributes) && array_key_exists('requests_counter', $attributesOriginal)) {
            $same_requests_counter = (($attributes['requests_counter'] == $attributesOriginal['requests_counter']));
        }

        // [TRỤ CỘT 1]: Nếu tài sản không nằm trong luồng checkout/checkin, ghi nhận nhật ký cập nhật (update).
        // Các thao tác checkout/checkin/audit đã tự ghi action_log riêng; luồng audit dùng unsetEventDispatcher().
        if (array_key_exists('assigned_to', $attributes) && array_key_exists('assigned_to', $attributesOriginal)
            && ($attributes['assigned_to'] == $attributesOriginal['assigned_to'])
            && ($same_checkout_counter) && ($same_checkin_counter) && ($same_requests_counter)
            && ($attributes['last_checkout'] == $attributesOriginal['last_checkout']) && (! $restoring_or_deleting)) {
            $changed = [];

            foreach ($asset->getRawOriginal() as $key => $value) {
                if ((array_key_exists($key, $asset->getAttributes())) && ($asset->getRawOriginal()[$key] != $asset->getAttributes()[$key])) {
                    $changed[$key]['old'] = $asset->getRawOriginal()[$key];
                    $changed[$key]['new'] = $asset->getAttributes()[$key];
                }
            }

            if (empty($changed)) {
                return;
            }

            $logAction = new Actionlog;
            $logAction->item_type = Asset::class;
            $logAction->item_id = $asset->id;
            $logAction->action_date = date('Y-m-d H:i:s');
            $logAction->created_at = date('Y-m-d H:i:s');
            $logAction->created_by = auth()->id();
            $logAction->log_meta = json_encode($changed);
            $logAction->logaction('update');
        }
    }

    /**
     * Kịch bản / Chức năng: Lắng nghe sự kiện tạo mới tài sản (created), tự động tăng mã tag và tạo đơn hàng OrderItem
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: created(Asset $asset)
     * Nghiệp vụ: Khởi tạo dữ liệu kiểm toán ban đầu và tăng next_auto_tag_base.
     *
     * @return void
     */
    public function created(Asset $asset)
    {
        if ($settings = Setting::getSettings()) {
            $tag = $asset->asset_tag;
            $prefix = (string) ($settings->auto_increment_prefix ?? '');
            $number = substr($tag, strlen($prefix));
            // IF - auto_increment_assets is on, AND (there is no prefix OR the prefix matches the start of the tag)
            //      AND the rest of the string after the prefix is all digits, THEN...
            if ($settings->auto_increment_assets && ($prefix == '' || strpos($tag, $prefix) === 0) && preg_match('/\d+/', $number) === 1) {
                // new way of auto-trueing-up auto_increment ID's
                $next_asset_tag = intval($number, 10) + 1;
                // we had to use 'intval' because the $number could be '01234' and
                // might get interpreted in Octal instead of decimal

                // only modify the 'next' one if it's *bigger* than the stored base
                //
                if ($next_asset_tag > $settings->next_auto_tag_base && $next_asset_tag < PHP_INT_MAX) {
                    $settings->next_auto_tag_base = $next_asset_tag;
                    $settings->save();
                }

            } else {
                // legacy method
                $settings->increment('next_auto_tag_base');
                $settings->save();
            }
        }

        $logAction = new Actionlog;
        $logAction->item_type = Asset::class; // can we instead say $logAction->item = $asset ?
        $logAction->item_id = $asset->id;
        $logAction->action_date = date('Y-m-d H:i:s');
        $logAction->created_at = date('Y-m-d H:i:s');
        // See AssetModelObserver::created for the seeder-friendly
        // auth fallback rationale.
        $logAction->created_by = auth()->id() ?? $asset->created_by;
        if ($asset->imported) {
            $logAction->setActionSource('importer');
        }
        $logAction->logaction('create');

        // Every new asset is a transaction: supplier, price, currency,
        // date. Record it as Order + OrderItem regardless of whether
        // the operator typed an order_number. Only dedupe on the tuple
        // when a real order_number label is present. A blank label is a
        // distinct transaction each time. Skip if the AssetImporter
        // already wrote the OrderItem for this row.
        $existingLine = OrderItem::where('item_type', Asset::class)
            ->where('item_id', $asset->id)
            ->exists();

        if (! $existingLine) {
            $orderNumber = trim((string) ($asset->order_number ?? '')) ?: null;

            if ($orderNumber !== null) {
                $order = Order::firstOrNew(
                    [
                        'order_number' => $orderNumber,
                        'supplier_id' => $asset->supplier_id,
                        'company_id' => $asset->company_id,
                    ],
                    [
                        'purchase_date' => $asset->purchase_date,
                    ],
                );
                if (! $order->exists) {
                    $order->created_by = auth()->id();
                    $order->save();
                }
            } else {
                $order = new Order([
                    'order_number' => null,
                    'supplier_id' => $asset->supplier_id,
                    'company_id' => $asset->company_id,
                    'purchase_date' => $asset->purchase_date,
                ]);
                $order->created_by = auth()->id();
                $order->save();
            }

            $orderItem = new OrderItem([
                'order_id' => $order->id,
                'item_type' => Asset::class,
                'item_id' => $asset->id,
                'qty' => 1,
                'price' => $asset->purchase_cost,
            ]);
            $orderItem->created_by = $asset->created_by ?? auth()->id();
            $orderItem->save();
        }
    }

    /**
     * Kịch bản / Chức năng: Đồng bộ OrderItem tương ứng khi chi phí mua hoặc số đơn hàng tài sản thay đổi
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: updated(Asset $asset)
     * Nghiệp vụ: Đảm bảo tính nhất quán dữ liệu tài chính giữa Asset và OrderItem.
     *
     * Keep the asset's linked OrderItem (and its parent Order) in
     * step with edits to `purchase_cost` / `order_number` so downstream
     * order-side reads (lastOrderDefaults, order-based reports) don't
     * diverge from the current asset row. Only fires when those
     * specific fields actually change, so unrelated saves stay cheap.
     *
     * Scope note: this handles the two fields the bulk edit form
     * writes on the order-details side. Broader drift on
     * `supplier_id`, `purchase_date`, `company_id`, and the missing
     * per-asset `currency` column are captured in the orders-sync
     * follow-up. See GH #19564.
     */
    public function updated(Asset $asset): void
    {
        if (! $asset->wasChanged(['purchase_cost', 'order_number'])) {
            return;
        }

        $orderItem = OrderItem::where('item_type', Asset::class)
            ->where('item_id', $asset->id)
            ->first();

        if (! $orderItem) {
            // Legacy assets that predate the orders refactor may not
            // have an OrderItem row. Skip silently — the create-path
            // is the only place that mints one.
            return;
        }

        if ($asset->wasChanged('purchase_cost')) {
            $orderItem->price = $asset->purchase_cost;
            $orderItem->save();
        }

        if ($asset->wasChanged('order_number')) {
            $newNumber = trim((string) ($asset->order_number ?? '')) ?: null;
            $oldOrderId = $orderItem->order_id;

            // Rebuild the (order_number, supplier_id, company_id)
            // dedupe key from the create-path. A blank order_number
            // becomes a distinct Order each time, matching create.
            if ($newNumber !== null) {
                $targetOrder = Order::firstOrNew(
                    [
                        'order_number' => $newNumber,
                        'supplier_id' => $asset->supplier_id,
                        'company_id' => $asset->company_id,
                    ],
                    [
                        'purchase_date' => $asset->purchase_date,
                    ],
                );
                if (! $targetOrder->exists) {
                    $targetOrder->created_by = auth()->id() ?? $asset->created_by;
                    $targetOrder->save();
                }
            } else {
                $targetOrder = new Order([
                    'order_number' => null,
                    'supplier_id' => $asset->supplier_id,
                    'company_id' => $asset->company_id,
                    'purchase_date' => $asset->purchase_date,
                ]);
                $targetOrder->created_by = auth()->id() ?? $asset->created_by;
                $targetOrder->save();
            }

            $orderItem->order_id = $targetOrder->id;
            $orderItem->save();

            // Clean up the previous Order if nothing else points at
            // it. Avoids leaving orphan rows behind when a rename
            // happens to be the only OrderItem on the old Order.
            if ($oldOrderId && $oldOrderId !== $targetOrder->id) {
                $oldOrder = Order::find($oldOrderId);
                if ($oldOrder && $oldOrder->orderItems()->count() === 0) {
                    $oldOrder->delete();
                }
            }
        }
    }

    /**
     * Kịch bản / Chức năng: Xử lý sự kiện xóa tài sản (deleting) và ghi nhật ký kiểm toán
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: deleting(Asset $asset)
     * Nghiệp vụ: Ghi nhận vết xóa tài sản phục vụ truy vết kiểm toán và quản lý vòng đời.
     *
     * @return void
     */
    public function deleting(Asset $asset)
    {
        $logAction = new Actionlog;
        $logAction->item_type = Asset::class;
        $logAction->item_id = $asset->id;
        $logAction->created_at = date('Y-m-d H:i:s');
        $logAction->action_date = date('Y-m-d H:i:s');
        $logAction->created_by = auth()->id();
        $logAction->logaction('delete');

        // Sync-adapter identity rows would otherwise become orphans
        // that violate the unique(source, external_id) constraint on
        // the next sync run when the vendor keeps reporting the same
        // host. If the admin later restores the asset the link is gone,
        // and the next sync creates a fresh identity for it.
        DB::table('asset_external_sources')->where('asset_id', $asset->id)->delete();
    }

    /**
     * Kịch bản / Chức năng: Xử lý sự kiện khôi phục tài sản bị xóa mềm (restoring)
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: restoring(Asset $asset)
     * Nghiệp vụ: Ghi nhật ký restore và ngăn chặn hành vi double logging.
     *
     * @return void
     */
    public function restoring(Asset $asset)
    {
        $logAction = new Actionlog;
        $logAction->item_type = Asset::class;
        $logAction->item_id = $asset->id;
        $logAction->action_date = date('Y-m-d H:i:s');
        $logAction->created_at = date('Y-m-d H:i:s');
        $logAction->created_by = auth()->id();
        $logAction->logaction('restore');
    }

    /**
     * Kịch bản / Chức năng: Lắng nghe sự kiện trước khi lưu tài sản (saving)
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: saving(Asset $asset)
     * Nghiệp vụ: Chuẩn hóa tính toán ngày hết hạn vòng đời EOL trước khi lưu vào CSDL.
     *
     * Executes every time an asset is saved.
     *
     * This matters specifically because any database fields affected here MUST already exist on
     * the assets table (and/or any related models), or related migrations WILL fail.
     *
     * For example, if there is a database migration that's a bit older and modifies an asset, if the save
     * fires before a field gets created in a later migration and that field in the later migration
     * is used in this observer, it doesn't actually exist yet and the migration will break unless we
     * use saveQuietly() in the migration which skips this observer.
     *
     * @see https://github.com/grokability/snipe-it/issues/13723#issuecomment-1761315938
     */
    public function saving(Asset $asset)
    {
        // determine if calculated eol and then calculate it - this should only happen on a new asset
        if (is_null($asset->asset_eol_date) && ! is_null($asset->purchase_date) && ($asset->model?->eol > 0)) {
            $asset->asset_eol_date = $asset->purchase_date->addMonths($asset->model->eol)->format('Y-m-d');
            $asset->eol_explicit = false;
        }

        // determine if explicit and set eol_explicit to true
        if (! is_null($asset->asset_eol_date) && ! is_null($asset->purchase_date)) {
            if ($asset->model?->eol > 0) {
                $months = (int) Carbon::parse($asset->asset_eol_date)->diffInMonths($asset->purchase_date, true);
                if ($months != $asset->model->eol) {
                    $asset->eol_explicit = true;
                }
            }
        } elseif (! is_null($asset->asset_eol_date) && is_null($asset->purchase_date)) {
            $asset->eol_explicit = true;
        }

        if ((! is_null($asset->asset_eol_date)) && (! is_null($asset->purchase_date)) && (is_null($asset->model?->eol) || ($asset->model?->eol == 0))) {
            $asset->eol_explicit = true;
        }
    }
}
