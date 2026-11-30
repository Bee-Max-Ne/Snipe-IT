<?php

namespace App\Policies;

use App\Models\User;

abstract class CheckoutablePermissionsPolicy extends SnipePermissionsPolicy
{
    /**
     * Kịch bản / Chức năng: Kiểm tra phân quyền người dùng có quyền cấp phát tài sản/mục (checkout)
     * Phân vùng: Phân vùng 1 — Quyền hạn Cấp phát
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: checkout(User $user, $item = null)
     * Nghiệp vụ: Xác nhận cờ quyền hạn {columnName}.checkout của User (403 Forbidden nếu không có quyền).
     *
     * Determine whether the user can checkout the accessory.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function checkout(User $user, $item = null)
    {
        return $user->hasAccess($this->columnName().'.checkout');
    }

    /**
     * Kịch bản / Chức năng: Kiểm tra phân quyền người dùng có quyền thu hồi tài sản/mục (checkin)
     * Phân vùng: Phân vùng 1 — Quyền hạn Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: checkin(User $user, $item = null)
     * Nghiệp vụ: Xác nhận cờ quyền hạn {columnName}.checkin của User (403 Forbidden nếu không có quyền).
     *
     * Determine whether the user can checkin the accessory.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function checkin(User $user, $item = null)
    {
        return $user->hasAccess($this->columnName().'.checkin');
    }

    /**
     * Kịch bản / Chức năng: Kiểm tra quyền quản lý tổng thể tài sản/mục (manage)
     * Phân vùng: Phân vùng 1 — Module API Checkout / Checkin & Cấp phát / Thu hồi
     * Do: 2312718: Phạm Nguyễn Ngọc Phước
     * Phương thức: manage(User $user, $item = null)
     * Nghiệp vụ: Xác nhận User có ít nhất 1 trong các quyền checkin, edit hoặc checkout.
     *
     * Determine whether the user can manage the accessory.
     *
     * @param  \App\User  $user
     * @return mixed
     */
    public function manage(User $user, $item = null)
    {
        return $user->hasAccess($this->columnName().'.checkin')
             || $user->hasAccess($this->columnName().'.edit')
             || $user->hasAccess($this->columnName().'.checkout');
    }
}
