<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;

/**
 * ==============================================================================
 * CHÍNH SÁCH PHÂN QUYỀN TÀI SẢN (ASSET POLICY)
 * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
 * Do: 2312718: Phạm Nguyễn Ngọc Phước (Lead QA - Nhóm 05)
 * 
 * Mục tiêu:
 * Kiểm soát chốt chặn an ninh RBAC cho các thao tác cấp phát (checkout), thu hồi (checkin),
 * kiểm toán (audit) và xem tài sản có thể yêu cầu mượn (requestable).
 * ==============================================================================
 */
class AssetPolicy extends CheckoutablePermissionsPolicy
{
    protected function columnName()
    {
        return 'assets';
    }

    /**
     * Kịch bản / Chức năng: Kiểm tra quyền xem danh sách tài sản có thể yêu cầu mượn (requestable)
     * Phân vùng: Phân vùng 1 — Quyền hạn Yêu cầu mượn
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: viewRequestable(User $user, ?Asset $asset = null)
     * Nghiệp vụ: Xác nhận cờ quyền hạn assets.view.requestable của User.
     */
    public function viewRequestable(User $user, ?Asset $asset = null)
    {
        return $user->hasAccess('assets.view.requestable');
    }

    /**
     * Kịch bản / Chức năng: Kiểm tra quyền thực hiện kiểm toán tài sản (audit)
     * Phân vùng: Phân vùng 1 — Quyền hạn Kiểm toán
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: audit(User $user, ?Asset $asset = null)
     * Nghiệp vụ: Xác nhận cờ quyền hạn assets.audit của User.
     */
    public function audit(User $user, ?Asset $asset = null)
    {
        return $user->hasAccess('assets.audit');
    }

    /**
     * Kịch bản / Chức năng: Kiểm tra quyền thao tác tệp đính kèm của tài sản (files)
     * Phân vùng: Phân vùng 1 — Quản lý Tài liệu
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: files(User $user, $item = null)
     */
    public function files(User $user, $item = null)
    {
        return $user->hasAccess($this->columnName().'.files');
    }
}
