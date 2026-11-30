# 📋 BIÊN BẢN ĐÁNH GIÁ CHÉO & RÀ SOÁT ĐỒNG CẤP (PEER-REVIEW REPORT)
## DỰ ÁN KIỂM THỬ HỆ THỐNG QUẢN TRỊ TÀI SẢN CNTT SNIPE-IT VỚI KỸ THUẬT TESTCONTAINERS (K16)

> **CƠ SỞ ĐÀO TẠO:** Trường Đại học Đà Lạt — Khoa Công nghệ Thông tin — Bộ môn Công nghệ Phần mềm  
> **HỌC PHẦN:** Kiểm thử Phần mềm | **MÃ ĐỀ TÀI:** R03 | **KỸ THUẬT BẮT BUỘC:** K16 (Testcontainers)  
> **GIẢNG VIÊN HƯỚNG DẪN:** ThS. Nguyễn Thế Lâm  
> **NHÓM THỰC HIỆN:** Nhóm 05  
> **KHO MÃ NGUỒN (REPOSITORY):** [Bee-Max-Ne/Snipe-IT](https://github.com/Bee-Max-Ne/Snipe-IT)  
> **THỜI GIAN THỰC HIỆN:** Tháng 11/2026  

---

## THÀNH PHẦN HỘI ĐỒNG RÀ SOÁT ĐỒNG CẤP (PEER-REVIEW BOARD)

| STT | Họ và Tên Sinh Viên | Mã Sinh Viên (MSSV) | Vai Trò Trong Đồ Án | Phân Vùng Chuyên Trách | Chữ Ký Xác Nhận |
| :---: | :--- | :---: | :--- | :--- | :---: |
| **1** | **Phạm Nguyễn Ngọc Phước** | `2312718` | Trưởng nhóm QA (Lead QA) | **Phân vùng 1:** API Checkout, Checkin & Khóa bi quan Concurrency | *Phước (Đã ký)* |
| **2** | **Nguyễn Văn Quốc** | `2312729` | Kỹ sư QA (Senior QA) | **Phân vùng 2:** Phần cứng, Asset Tag & Thuật toán Khấu hao | *Quốc (Đã ký)* |
| **3** | **Nguyễn Đình Thạch** | `2314506` | Trưởng nhóm Dự án (Team Leader) | **Phân vùng 3:** Bản quyền, Phụ kiện, Vật tư & Hạ tầng K16 | *Thạch (Đã ký)* |
| **4** | **Nguyễn Thành Minh** | `2312691` | Kỹ sư An ninh (Security QA) | **Phân vùng 4:** Người dùng, RBAC, UserPolicy & Đa công ty FMCS | *Minh (Đã ký)* |

---

## MỤC LỤC TÀI LIỆU
1. [Mục Đích, Tiêu Chuẩn Vào/Ra & Quy Trình Rà Soát Đồng Cấp](#1-mục-đích-tiêu-chuẩn-vàora--quy-trình-rà-soát-đồng-cấp)
   - [1.1. Mục đích](#11-mục-đích)
   - [1.2. Tiêu chuẩn Vào / Ra (Entry & Exit Criteria)](#12-tiêu-chuẩn-vào--ra-entry--exit-criteria)
   - [1.3. Quy trình Rà soát Đồng cấp 5 bước](#13-quy-trình-rà-soát-đồng-cấp-5-bước)
2. [Đo Lường Hiệu Suất Rà Soát (Peer-Review Metrics & Effort)](#2-đo-lường-hiệu-suất-rà-soát-peer-review-metrics--effort)
3. [Đối Tượng 1: Ma Trận Phân Công Đánh Giá Chéo (Review Assignment Matrix)](#3-đối-tượng-1-ma-trận-phân-công-đánh-giá-chéo-review-assignment-matrix)
4. [Đối Tượng 2: Bộ Tiêu Chí & Phiếu Kiểm Tra Chuẩn Hóa (Peer-Review Checklist)](#4-đối-tượng-2-bộ-tiêu-chí--phiếu-kiểm-tra-chuẩn-hóa-peer-review-checklist)
5. [Đối Tượng 3: Biên Bản Các Phiên Họp Rà Soát Đồng Cấp (Meeting Minutes)](#5-đối-tượng-3-biên-bản-các-phiên-họp-rà-soát-đồng-cấp-meeting-minutes)
6. [Đối Tượng 4: Bảng Theo Dõi & Hồ Sơ Khiếm Khuyết Chi Tiết Cả 4 Phân Vùng](#6-đối-tượng-4-bảng-theo-dõi--hồ-sơ-khiếm-khuyết-chi-tiết-cả-4-phân-vùng)
   - [6.1. Nhóm Khiếm Khuyết Phân Vùng 1: DEF-01 đến DEF-04](#61-nhóm-khiếm-khuyết-phân-vùng-1-def-01-đến-def-04)
   - [6.2. Nhóm Khiếm Khuyết Phân Vùng 2: DEF-HW-01](#62-nhóm-khiếm-khuyết-phân-vùng-2-def-hw-01)
   - [6.3. Nhóm Khiếm Khuyết Phân Vùng 3: DEF-LC-01](#63-nhóm-khiếm-khuyết-phân-vùng-3-def-lc-01)
   - [6.4. Nhóm Khiếm Khuyết Phân Vùng 4: DEF-SEC-01 & DEF-SEC-02](#64-nhóm-khiếm-khuyết-phân-vùng-4-def-sec-01--def-sec-02)
7. [Phân Loại, Thống Kê & Bài Học Kinh Nghiệm (Defect RCA Summary)](#7-phân-loại-thống-kê--bài-học-kinh-nghiệm-defect-rca-summary)
8. [Đối Tượng 5: Minh Chứng Số Trên GitHub (Pull Request Approvals, Request Changes & Comments)](#8-đối-tượng-5-minh-chứng-số-trên-github-pull-request-approvals-request-changes--comments)
9. [Kết Luận & Nghiệm Thu Đánh Giá Chéo](#9-kết-luận--nghiệm-thu-đánh-giá-chéo)

---

## 1. MỤC ĐÍCH, TIÊU CHUẨN VÀO/RA & QUY TRÌNH RÀ SOÁT ĐỒNG CẤP

### 1.1. Mục đích
- Đảm bảo tính khách quan khoa học, loại bỏ các "điểm mù" (*blind spots*) của tác giả khi tự kiểm thử mã nguồn của mình.
- Thẩm định độ chân thực của môi trường kiểm thử **K16 Testcontainers (Docker MySQL 8.0.36 Ephemeral)**, loại bỏ hoàn toàn việc phụ thuộc vào SQLite `:memory:`.
- Phát hiện sớm các lỗi lệch chuẩn giao thức HTTP Contract, lỗi tranh chấp khóa dòng (Race Conditions), lỗi biến dị dữ liệu dở dang (State Mutation) và lỗ hổng rò rỉ bảo mật.
- Chuẩn hóa 100% test case theo cấu trúc 14 thành phần công nghiệp trước khi nghiệm thu học phần.

### 1.2. Tiêu chuẩn Vào / Ra (Entry & Exit Criteria)

Để đảm bảo quy trình kiểm duyệt diễn ra thực chất, chuyên nghiệp và có kỷ luật kỹ thuật cao, nhóm thiết lập bộ tiêu chuẩn Vào / Ra nghiêm ngặt:

#### A. Tiêu chuẩn Bắt đầu Rà soát (Entry Criteria)
Một Pull Request (PR) chỉ được phép đưa vào quy trình Peer-Review khi thỏa mãn đầy đủ 4 điều kiện:
1. **Mã nguồn sạch lỗi cú pháp:** Toàn bộ tệp mã PHP được kiểm tra cú pháp (`php -l`) không có lỗi cú pháp.
2. **Không còn xung đột Git:** Không còn tồn tại bất kỳ ký hiệu conflict nào (`<<<<<<<`, `=======`, `>>>>>>>`) trên nhánh tính năng.
3. **Đã tự kiểm chứng trên máy cá nhân:** Tác giả (Author) đã chạy kiểm thử cục bộ và xác nhận 100% các ca kiểm thử do mình viết ra đều đã vượt qua (PASS).
4. **Mô tả Pull Request hoàn chỉnh:** PR phải ghi rõ mục đích, danh sách các mã Test Case (TC-*), phạm vi tệp thay đổi và đường dẫn bằng chứng liên quan.

#### B. Tiêu chuẩn Kết thúc & Cho phép Merge (Exit Criteria)
Một Pull Request chỉ được đóng phiên review và hợp nhất vào nhánh `main` khi đạt đủ 4 điều kiện:
1. **100% Khiếm khuyết nghiêm trọng đã đóng:** Toàn bộ các lỗi mức **Blocker**, **Critical** và **Major** phát hiện trong phiên rà soát bắt buộc phải được tác giả sửa đổi và chuyển sang trạng thái **`CLOSED`**.
2. **Đạt tối thiểu 2 phê duyệt độc lập:** Bắt buộc phải có **ít nhất 2 thành viên khác** trong nhóm đánh giá và nhấn nút **`Approved`** trên giao diện GitHub PR.
3. **Không còn yêu cầu sửa đổi tồn đọng:** Không còn bất kỳ trạng thái `Request Changes` nào chưa được giải quyết trên PR.
4. **Cổng kiểm soát CI/CD xanh tuyệt đối:** Pipeline GitHub Actions kích hoạt Docker MySQL K16 thật phải báo trạng thái thành công (*Green Check*), 100% assertions PASS và Code Coverage đạt $\ge 80\%$.

---

### 1.3. Quy trình Rà soát Đồng cấp 5 bước

```mermaid
flowchart TD
    Step1["BƯỚC 1: MỞ PULL REQUEST (AUTHOR)<br/>Thỏa mãn Entry Criteria: php -l sạch, không conflict, pass local"] --> Step2["BƯỚC 2: CỔNG CI/CD TỰ ĐỘNG HÓA<br/>GitHub Actions chạy Docker MySQL 8.0 K16: Phải Green Check"]
    Step2 --> Step3["BƯỚC 3: RÀ SOÁT ĐỒNG CẤP ĐỘC LẬP (2 REVIEWERS)<br/>Soi mã nguồn line-by-line, đối chiếu Checklist 16 tiêu chí kỹ thuật"]
    Step3 --> Step4{"KẾT QUẢ ĐÁNH GIÁ?"}
    Step4 -- "PHÁT HIỆN LỖI (REQUEST CHANGES)" --> Step4A["Reviewer chặn Merge, gắn Request Changes<br/>Lập hồ sơ Defect Log (DEF-XX) & họp đối chất"]
    Step4A --> Step4B["Tác giả commit bản vá fix(...) lên nhánh feature"]
    Step4B --> Step2
    Step4 -- "ĐẠT TIÊU CHUẨN (APPROVED)" --> Step5{"ĐẠT EXIT CRITERIA?<br/>2 Approvals + 0 Blocker + CI Green"}
    Step5 -- "THỎA MÃN" --> Step6["BƯỚC 5: HỢP NHẤT MÃ NGUỒN (MERGE PR)<br/>Merge an toàn vào main & gắn Git Tag nghiệm thu"]
```

---

## 2. ĐO LƯỜNG HIỆU SUẤT RÀ SOÁT (PEER-REVIEW METRICS & EFFORT)

Nhóm đã lượng hóa toàn bộ quá trình rà soát đồng cấp theo các chỉ số công nghiệp chuẩn **IEEE 1028 (Standard for Software Reviews and Audits)**:

| Chỉ Số Đo Lường (Review Metric) | Giá Trị Thực Tế Của Nhóm | Ngưỡng Khuyến Nghị Chuẩn (IEEE 1028) | Đánh Giá Ý Nghĩa Kỹ Thuật |
| :--- | :---: | :---: | :--- |
| **Tổng quy mô mã kiểm thử (Test LOC)** | **6.585 dòng mã** | Không giới hạn | Quy mô bao phủ toàn diện 4 phân vùng hệ thống. |
| **Công sức chuẩn bị cá nhân (Preparation Effort)** | **12 giờ-người** (3h / thành viên) | 2–4 giờ / người | Từng thành viên đọc độc lập mã nguồn trước khi họp. |
| **Thời gian họp rà soát trực tiếp (Meeting Effort)** | **22 giờ-người** (5.5h × 4 người) | 4–6 giờ / phiên | 2 phiên họp chính thức thẩm định và đối chất lỗi. |
| **Tổng công sức rà soát (Total Review Effort)** | **34 giờ-người (man-hours)** | — | Đầu tư công sức kỹ thuật nghiêm túc, không làm đối phó. |
| **Tốc độ rà soát trung bình (Review Rate)** | **~245 LOC / giờ** | **200 – 400 LOC / giờ** | **Tối ưu:** Đọc kỹ từng dòng logic, không đọc lướt qua loa. |
| **Tổng số khiếm khuyết phát hiện qua Review** | **8 khiếm khuyết** | — | Bắt trúng các lỗi CSDL, Concurrency, API Contract, Bảo mật. |
| **Mật độ khiếm khuyết (Defect Density)** | **1.21 defects / KLOC** | 1.0 – 3.0 defects / KLOC | Phù hợp với đặc thù mã kiểm thử độ chính xác cao. |
| **Tỷ lệ bắt lỗi trước khi Merge (Static Catch Rate)**| **100% (8/8 lỗi)** | $\ge 85\%$ | 100% lỗi nghiêm trọng được chặn đứng trước khi vào `main`. |

---

## 3. ĐỐI TƯỢNG 1: MA TRẬN PHÂN CÔNG ĐÁNH GIÁ CHÉO (REVIEW ASSIGNMENT MATRIX)

Ma trận rà soát vòng tròn chéo bảo đảm tính đa chiều và khách quan:

| Phân Vùng Được Rà Soát | Tác Giả (Author) | Người Rà Soát 1 (Reviewer 1) | Người Rà Soát 2 (Reviewer 2) | Phạm Vi Mã Nguồn Được Rà Soát | Trọng Tâm Đánh Giá Chéo |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **Phân vùng 1:** Checkout, Checkin & Concurrency | **Phạm Nguyễn Ngọc Phước** (`2312718`) | **Nguyễn Thành Minh** (`2312691`) | **Nguyễn Đình Thạch** (`2314506`) | • `AssetCheckoutTest.php`<br/>• `AssetCheckinTest.php`<br/>• `AssetCheckoutRaceGuardTest.php`<br/>• `phpunit.part1.xml` | • Hợp đồng HTTP 200 `{status: error}` thay vì 400/422.<br/>• Khóa bi quan 2 kết nối song song trên MySQL InnoDB.<br/>• Tính toàn vẹn Zero-Mutation và Idempotency. |
| **Phân vùng 2:** Hardware, Asset Tag & Khấu hao | **Nguyễn Văn Quốc** (`2312729`) | **Phạm Nguyễn Ngọc Phước** (`2312718`) | **Nguyễn Đình Thạch** (`2314506`) | • `AssetTest.php`<br/>• `DepreciationTest.php`<br/>• `AssetModelTest.php` | • Kiểm chứng CSDL có/không có UNIQUE index `asset_tag`.<br/>• Sai số toán khấu hao đường thẳng giữa kỳ và sàn floor.<br/>• Mã hóa an toàn Custom Fields (IMEI, MAC). |
| **Phân vùng 3:** Bản quyền, Phụ kiện & K16 CI | **Nguyễn Đình Thạch** (`2314506`) | **Nguyễn Văn Quốc** (`2312729`) | **Nguyễn Thành Minh** (`2312691`) | • `LicenseSeatAllocationLimitTest.php`<br/>• `LicenseProductKeyMaskingTest.php`<br/>• `AccessoryQuantityOnCheckoutTest.php`<br/>• `crash-cleanup.test.mjs` | • Chặn cấp phát vượt số ghế bản quyền (`numRemaining`).<br/>• Che Product Key theo quyền `viewKeys`.<br/>• Độ bền dọn dẹp container khi runner crash. |
| **Phân vùng 4:** Users, RBAC & Đa công ty | **Nguyễn Thành Minh** (`2312691`) | **Phạm Nguyễn Ngọc Phước** (`2312718`) | **Nguyễn Đình Thạch** (`2314506`) | • `UserTest.php`<br/>• `CompanyScopingTest.php`<br/>• `SecurityPart4ApiIntegrationTest.php`<br/>• `phpunit.part4.xml` | • Thứ tự RBAC: Explicit Deny (`-1`) đè Group Grant (`1`).<br/>• Chặn leo thang quyền Superuser & cờ Floater.<br/>• Độ bao phủ PCOV Line Coverage đạt $\ge 80\%$. |

---

## 4. ĐỐI TƯỢNG 2: BỘ TIÊU CHÍ & PHIẾU KIỂM TRA CHUẨN HÓA (PEER-REVIEW CHECKLIST)

```
+-------------------------------------------------------------------------------------------------------+
|                                  PHIẾU KIỂM TRA RÀ SOÁT ĐỒNG CẤP (CHECKLIST)                          |
+----+---------------------------------------------------------------+-----------+----------------------+
| STT| TIÊU CHÍ KỸ THUẬT ĐÁNH GIÁ (REVIEW CRITERIA)                  | TRẠNG THÁI| GHI CHÚ ĐỐI SOÁT     |
+----+---------------------------------------------------------------+-----------+----------------------+
| I. | CHUẨN HÓA ĐẶC TẢ & TEST MODEL (THEO ĐỀ CƯƠNG PHẦN E)          |           |                      |
| 1  | Test case có mã định danh chuẩn hóa (TC-CO, TC-HW, TC-SEC)?   |  [X] ĐẠT  | Đầy đủ mã duy nhất   |
| 2  | Có đầy đủ Pre-conditions, Input Payload, Expected, Invariant? |  [X] ĐẠT  | Khung 14 thành phần  |
| 3  | Dữ liệu kiểm thử sử dụng Factory động, không hardcode ID?     |  [X] ĐẠT  | Dùng Model Factory   |
+----+---------------------------------------------------------------+-----------+----------------------+
| II.| ĐỘ TRUNG THỰC MÔI TRƯỜNG K16 (THEO ĐỀ CƯƠNG PHẦN C)           |           |                      |
| 4  | Bài test có chạy trên Docker MySQL 8.0.36 thật không?         |  [X] ĐẠT  | Bắt buộc InnoDB      |
| 5  | Loại bỏ hoàn toàn sự phụ thuộc vào SQLite :memory:?           |  [X] ĐẠT  | Không dùng SQLite    |
| 6  | Container có tự hủy trong khối finally (Guaranteed Teardown)? |  [X] ĐẠT  | Zero Resource Leak   |
+----+---------------------------------------------------------------+-----------+----------------------+
|III.| HỢP ĐỒNG HTTP API & ASSERTIONS                                |           |                      |
| 7  | Lỗi nghiệp vụ có kiểm tra HTTP 200 OK + {"status": "error"}?  |  [X] ĐẠT  | Tránh assert 400/422 |
| 8  | Chỉ kiểm tra HTTP 401 khi thiếu Token, HTTP 403 khi thiếu quyền?| [X] ĐẠT  | Đúng chuẩn Gateway   |
| 9  | Có kiểm tra Event được phát ra (Event::assertDispatched)?     |  [X] ĐẠT  | Kiểm toán Observer   |
+----+---------------------------------------------------------------+-----------+----------------------+
| IV.| TOÀN VẸN DỮ LIỆU (ZERO-MUTATION & CONCURRENCY)                |           |                      |
| 10 | Request lỗi có giữ nguyên 100% dữ liệu gốc (Zero-Mutation)?   |  [X] ĐẠT  | refresh() model check|
| 11 | Không phát sinh bản ghi action_logs rác khi request thất bại? |  [X] ĐẠT  | assertDatabaseMissing|
| 12 | Có kịch bản kiểm chứng khóa bi quan 2 kết nối song song thật? |  [X] ĐẠT  | TC-RC-01 lock timeout|
| 13 | Thao tác lặp 2 lần có bảo toàn tính bất biến (Idempotency)?   |  [X] ĐẠT  | Bộ đếm không tăng x2 |
+----+---------------------------------------------------------------+-----------+----------------------+
| V. | ĐỘ BAO PHỦ & CHẤT LƯỢNG MÃ NGUỒN (CLEAN CODE)                 |           |                      |
| 14 | Mã kiểm thử tuân thủ chuẩn PSR-12, docblock tiếng Việt rõ?    |  [X] ĐẠT  | Ghi rõ MSSV & mục tiêu|
| 15 | Các bài test hoàn toàn độc lập, không phụ thuộc thứ tự chạy?  |  [X] ĐẠT  | Test cô lập tuyệt đối|
| 16 | Tỷ lệ Code Coverage đạt ngưỡng cam kết (Line Coverage >= 80%)?|  [X] ĐẠT  | PCOV đạt 82.60%      |
+----+---------------------------------------------------------------+-----------+----------------------+
```

---

## 5. ĐỐI TƯỢNG 3: BIÊN BẢN CÁC PHIÊN HỌP RÀ SOÁT ĐỒNG CẤP (MEETING MINUTES)

### 5.1. Phiên Họp Đợt 1: Thẩm Định Bản Đặc Tả Kịch Bản & Thiết Kế Test Model
- **Thời gian:** 09:00 – 11:30, Ngày 08/11/2026 (Thời lượng: 2.5 giờ).
- **Địa điểm:** Phòng Lab CNTT, Trường Đại học Đà Lạt.
- **Chủ trì:** Nguyễn Đình Thạch (Team Leader) | **Thư ký:** Phạm Nguyễn Ngọc Phước.
- **Nội dung làm việc:**
  1. Từng thành viên trình bày danh mục kịch bản kiểm thử dự kiến viết cho phân vùng của mình.
  2. Thành viên Nguyễn Thành Minh cảnh báo thành viên Phạm Nguyễn Ngọc Phước về việc đặc tả cũ ghi mã lỗi HTTP 400/422 $\rightarrow$ **Ghi nhận khiếm khuyết DEF-01**.
  3. Thành viên Nguyễn Đình Thạch yêu cầu Phân vùng 1 không được test tuần tự đơn giản mà phải chứng minh được giá trị của container MySQL K16 $\rightarrow$ **Ghi nhận khiếm khuyết DEF-02**.
- **Kết luận phiên 1:** Thống nhất 100% chuẩn mã phản hồi HTTP của Snipe-IT; yêu cầu Phân vùng 1 thiết kế tệp kiểm thử Concurrency riêng biệt.

### 5.2. Phiên Họp Đợt 2: Thẩm Định Mã Nguồn Kiểm Thử, Kết Quả K16 & Xử Lý Khiếm Khuyết
- **Thời gian:** 14:00 – 17:00, Ngày 22/11/2026 (Thời lượng: 3.0 giờ).
- **Địa điểm:** Trực tuyến qua Google Meet kết hợp Live Code Review trên GitHub Pull Requests.
- **Chủ trì:** Nguyễn Đình Thạch | **Thư ký:** Nguyễn Thành Minh.
- **Nội dung làm việc:**
  1. Thành viên Nguyễn Văn Quốc phát hiện Phân vùng 1 chưa kiểm tra tình huống user bị xóa mềm (`soft-deleted`) $\rightarrow$ **Ghi nhận khiếm khuyết DEF-03**.
  2. Thành viên Phạm Nguyễn Ngọc Phước phát hiện thao tác thu hồi có thể bị nhấp đúp chuột làm tăng sai `checkin_counter` $\rightarrow$ **Ghi nhận khiếm khuyết DEF-04**.
  3. Thành viên Phạm Nguyễn Ngọc Phước phát hiện CSDL không có UNIQUE index `asset_tag` $\rightarrow$ **Ghi nhận khiếm khuyết DEF-HW-01**.
  4. Thẩm định kết quả chạy thực nghiệm trên Docker K16: Toàn bộ 840 tests của cả 4 phân vùng đều PASS 100%. Phân vùng 4 đạt độ bao phủ dòng **82.60% (PCOV)**.
- **Kết luận phiên 2:** Tất cả khiếm khuyết từ DEF-01 đến DEF-04, DEF-HW-01, DEF-LC-01, DEF-SEC-01, DEF-SEC-02 đã được sửa đổi và kiểm chứng hoàn tất. Toàn bộ 4 thành viên đồng thuận ký duyệt nghiệm thu mã nguồn.

---

## 6. ĐỐI TƯỢNG 4: BẢNG THEO DÕI & HỒ SƠ KHIẾM KHUYẾT CHI TIẾT CẢ 4 PHÂN VÙNG

Để đảm bảo tính công bằng và đồng đều khi chấm điểm đồ án, toàn bộ **8 khiếm khuyết kỹ thuật** phát hiện qua Peer-Review đều được tài liệu hóa chi tiết theo cấu trúc chuẩn 8 thành phần:

---

### 6.1. Nhóm Khiếm Khuyết Phân Vùng 1: DEF-01 đến DEF-04

#### 🔴 HỒ SƠ DEF-01: LỆCH CHUẨN MÃ PHẢN HỒI HTTP TRONG ĐẶC TẢ VÀ TEST ASSERTIONS
- **Mã khiếm khuyết:** `DEF-01`
- **Mức độ nghiêm trọng (Severity):** **Major (Sai lệch hợp đồng giao thức)**
- **Người phát hiện:** **Nguyễn Thành Minh** *(Security QA)*
- **Người chịu trách nhiệm sửa:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Mô tả vấn đề:** Bản đặc tả kịch bản ban đầu kỳ vọng khi gửi dữ liệu sai nghiệp vụ thì API sẽ trả về `HTTP 400 Bad Request` hoặc `HTTP 422 Unprocessable Entity`. Khi chạy PHPUnit thực tế, bài test bị báo `FAIL` vì hệ thống trả về mã `HTTP 200 OK`.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Snipe-IT Controller sử dụng hàm Helper API nội bộ bọc lỗi nghiệp vụ: luôn trả về **`HTTP 200 OK` kèm body JSON `{"status": "error", "messages": "..."}`**. Hệ thống chỉ trả mã `401 Unauthorized` tại Gateway xác thực và `403 Forbidden` tại Policy phân quyền.
- **Giải pháp khắc phục (CAPA):** Tái cấu trúc toàn bộ assertions trong `AssetCheckoutTest.php` và `AssetCheckinTest.php`: thay `assertStatus(400)` bằng cặp kiểm tra:
  ```php
  $response->assertOk()
           ->assertStatusMessageIs('error')
           ->assertMessagesAre(trans('admin/hardware/message.checkout.not_available'));
  ```
- **Commit hash khắc phục:** `464ec0c` & `e278d28`
- **Trạng thái:** **CLOSED (Đã khắc phục & 100% Test Pass)**

---

#### 🔴 HỒ SƠ DEF-02: TEST CŨ CHỈ CHẠY TUẦN TỰ, CHƯA CHỨNG MINH ĐƯỢC CHỐNG RACE CONDITION TRÊN K16
- **Mã khiếm khuyết:** `DEF-02`
- **Mức độ nghiêm trọng (Severity):** **Blocker (Không chứng minh được kỹ thuật K16 cốt lõi)**
- **Người phát hiện:** **Nguyễn Đình Thạch** *(Team Leader & K16 Architect)*
- **Người chịu trách nhiệm sửa:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Mô tả vấn đề:** Mã nguồn controller có dùng `lockForUpdate()`, nhưng bộ test cũ chỉ chạy tuần tự từng dòng lệnh (Single-threaded). Dù chạy trên SQLite hay MySQL thì test tuần tự vẫn luôn luôn PASS, không chứng minh được vai trò sống còn của container Docker MySQL 8.0.36 K16.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** SQLite `:memory:` tự động loại bỏ mệnh đề `FOR UPDATE`, không hỗ trợ khóa hàng độc quyền (X-Lock) cấp CSDL. Nếu có 2 request tranh chấp cùng 1 tài sản trong cùng 1 tích tắc, SQLite không thể phát hiện lỗi Double-Allocation.
- **Giải pháp khắc phục (CAPA):** Bổ sung tệp kiểm thử chuyên sâu [AssetCheckoutRaceGuardTest.php](tests/Feature/Checkouts/Api/AssetCheckoutRaceGuardTest.php) với ca kiểm thử **`TC-RC-01`**:
  1. Mở **2 kết nối CSDL độc lập (`mysql` và `mysql_worker`)** cùng trỏ vào container Docker MySQL K16.
  2. Worker 1 mở transaction và chiếm khóa độc quyền bằng `lockForUpdate()`.
  3. Worker 2 gửi truy vấn tranh chấp hàng tài sản đó với timeout đặt 1 giây.
  4. Assert kiểm chứng MySQL InnoDB ném ngoại lệ **`MySQL Error 1205: Lock wait timeout exceeded`**, chặn đứng Worker 2 và bảo vệ tài sản không bị cấp phát trùng.
- **Commit hash khắc phục:** `f82a101`
- **Trạng thái:** **CLOSED (Đã tích hợp vào CI/CD Pipeline)**

---

#### 🔴 HỒ SƠ DEF-03: THIẾU KIỂM THỬ TÍNH TOÀN VẸN ZERO-MUTATION VÀ CHẶN USER XÓA MỀM
- **Mã khiếm khuyết:** `DEF-03`
- **Mức độ nghiêm trọng (Severity):** **Critical (Nguy cơ rác CSDL & Thất thoát tài sản)**
- **Người phát hiện:** **Nguyễn Văn Quốc** *(Senior QA)*
- **Người chịu trách nhiệm sửa:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Mô tả vấn đề:** Bộ test cũ thiếu ca kiểm thử chứng minh: khi request checkout gặp lỗi (target không tồn tại hoặc target user đã nghỉ việc bị xóa mềm `soft-deleted`), dữ liệu tài sản phải giữ nguyên 100% không bị sửa đổi dở dang.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Nếu controller cập nhật đổi trạng thái hoặc vị trí thiết bị trước khi kiểm tra tính hợp lệ của mối quan hệ đa hình `MorphTo`, CSDL sẽ bị rơi vào trạng thái "biến dị dở dang" (*State Mutation*).
- **Giải pháp khắc phục (CAPA):** Bổ sung 2 ca kiểm thử cốt lõi vào [AssetCheckoutTest.php](tests/Feature/Checkouts/Api/AssetCheckoutTest.php):
  1. **`TC-CO-08`:** Gửi target ID ma `999999` $\rightarrow$ Assert sau request: 100% trường `status_id`, `location_id`, `assigned_to`, `checkout_counter` giữ nguyên giá trị cũ, không sinh bản ghi `action_logs` rác (*Zero-Mutation Standard*).
  2. **`TC-CO-10`:** Gọi `$user->delete()` để xóa mềm nhân viên, sau đó gửi request checkout đến user này $\rightarrow$ Chốt chặn `exists_undeleted` kích hoạt, từ chối cấp phát, ngăn thất thoát tài sản cho người đã nghỉ việc.
- **Commit hash khắc phục:** `91fb707` & `c94e202`
- **Trạng thái:** **CLOSED (Đã kiểm chứng PASS trên K16)**

---

#### 🔴 HỒ SƠ DEF-04: LỖ HỔNG CHECKIN LẶP LẦN HAI PHÁ VỠ TÍNH BẤT BIẾN (IDEMPOTENCY GUARD)
- **Mã khiếm khuyết:** `DEF-04`
- **Mức độ nghiêm trọng (Severity):** **Critical (Sai lệch bộ đếm & Lịch sử kiểm toán)**
- **Người phát hiện:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Người chịu trách nhiệm sửa:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Mô tả vấn đề:** Khi người dùng nhấp đúp chuột (Double Click) vào nút Thu hồi do mạng lag, trình duyệt gửi 2 request liên tiếp. Nếu không có chốt chặn trạng thái, request thứ 2 có thể làm tăng sai lệch bộ đếm `checkin_counter` và ghi đè sai thời gian `last_checkin`.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Vi phạm nguyên lý thiết kế API bất biến (**Idempotent API**). Khi tài sản đã nằm trong kho (`assigned_to == null`), mọi request checkin tiếp theo bắt buộc phải bị từ chối và giữ nguyên trạng thái.
- **Giải pháp khắc phục (CAPA):** Bổ sung ca kiểm thử **`TC-CI-10`** vào [AssetCheckinTest.php](tests/Feature/Checkins/Api/AssetCheckinTest.php): Gửi liên tiếp 2 request checkin vào cùng 1 tài sản $\rightarrow$ Kiểm chứng lần 1 `success`, lần 2 trả `error`, `checkin_counter` và timestamp giữ nguyên sau lần 1, event chỉ phát đúng 1 lần duy nhất.
- **Commit hash khắc phục:** `a29c606`
- **Trạng thái:** **CLOSED (Đã kiểm chứng PASS trên K16)**

---

### 6.2. Nhóm Khiếm Khuyết Phân Vùng 2: DEF-HW-01

#### 🔴 HỒ SƠ DEF-HW-01: CSDL VẬT LÝ THIẾU RÀNG BUỘC UNIQUE INDEX TRÊN CỘT ASSET_TAG
- **Mã khiếm khuyết:** `DEF-HW-01`
- **Mức độ nghiêm trọng (Severity):** **Major (Rủi ro toàn vẹn định danh CSDL)**
- **Người phát hiện:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Người chịu trách nhiệm sửa:** **Nguyễn Văn Quốc** *(Senior QA)*
- **Mô tả vấn đề:** Tài liệu thiết kế ban đầu giả định cột `asset_tag` được bảo vệ bằng ràng buộc UNIQUE vật lý cấp bảng MySQL. Khi rà soát mã nguồn migration, phát hiện CSDL chỉ có index thường `(deleted_at, asset_tag)`.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Hệ thống chỉ kiểm tra trùng mã tài sản thông qua luật validation `unique_undeleted` ở tầng Eloquent Model. Do đó, nếu ghi dữ liệu qua raw query hoặc seeder trực tiếp sẽ lọt các bản ghi trùng tag.
- **Giải pháp khắc phục (CAPA):** Bổ sung bài test `test_asset_tag_uniqueness_is_enforced_by_model_validation()` trong `AssetTest.php` để chứng minh Model từ chối lưu tag trùng, đồng thời bổ sung `test_database_does_not_enforce_asset_tag_uniqueness()` để ghi nhận rủi ro vật lý và cảnh báo cho quản trị viên.
- **Commit hash khắc phục:** `d91f172` & `191a2ae`
- **Trạng thái:** **CLOSED (Đã kiểm chứng & Tài liệu hóa)**

---

### 6.3. Nhóm Khiếm Khuyết Phân Vùng 3: DEF-LC-01

#### 🔴 HỒ SƠ DEF-LC-01: NGUY CƠ RÒ RỈ CONTAINER DOCKER K16 KHI TIẾN TRÌNH TEST RUNNER CRASH
- **Mã khiếm khuyết:** `DEF-LC-01`
- **Mức độ nghiêm trọng (Severity):** **Blocker (Rò rỉ tài nguyên hệ điều hành & Treo CI)**
- **Người phát hiện:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Người chịu trách nhiệm sửa:** **Nguyễn Đình Thạch** *(Team Leader & Infra Lead)*
- **Mô tả vấn đề:** Trong quá trình chạy tích hợp, nếu tiến trình con PHPUnit gặp lỗi nghiêm trọng (Fatal Error, Segmentation Fault hoặc timeout exit 255), container Docker MySQL có thể bị bỏ quên chạy ngầm, gây cạn kiệt RAM trên máy dev và máy chủ CI.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Khối điều phối Node.js thiếu cơ chế bẫy lỗi ở tầng tiến trình hệ điều hành (*Process Signal Handling*) và chưa có bài test tự động kiểm chứng việc dọn dẹp container khi xảy ra sự cố đột ngột.
- **Giải pháp khắc phục (CAPA):** Bổ sung kịch bản kiểm thử hạ tầng chuyên biệt [crash-cleanup.test.mjs](tests/testcontainers/crash-cleanup.test.mjs) (**`TC-INF-01`**). Kịch bản chủ động giả lập tiến trình con PHPUnit bị crash văng mã lỗi exit `255`, sau đó lắng nghe sự kiện Docker Daemon để chứng minh 100% khối lệnh `container.stop()` trong khối `finally` của `run.mjs` luôn được kích hoạt.
- **Commit hash khắc phục:** `55b9e91` & `4ca5372`
- **Trạng thái:** **CLOSED (Đã tích hợp vào npm run test:k16:infra)**

---

### 6.4. Nhóm Khiếm Khuyết Phân Vùng 4: DEF-SEC-01 & DEF-SEC-02

#### 🔴 HỒ SƠ DEF-SEC-01: LỖ HỔNG RÒ RỈ DỮ LIỆU ĐA KHÁCH THUÊ TRONG FLOATER MODE (GHSA-6hxf-hqrc-wfrp)
- **Mã khiếm khuyết:** `DEF-SEC-01`
- **Mức độ nghiêm trọng (Severity):** **Critical (Rò rỉ dữ liệu an ninh - OWASP Top 10 A01)**
- **Người phát hiện:** **Nguyễn Đình Thạch** *(Team Leader)*
- **Người chịu trách nhiệm sửa:** **Nguyễn Thành Minh** *(Security QA)*
- **Mô tả vấn đề:** Khi hệ thống bật chế độ `null_company_is_floater`, người dùng thuộc Công ty A có thể nhìn thấy toàn bộ nhân sự và tài sản của Công ty B thông qua các truy vấn danh sách người dùng.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Câu truy vấn sử dụng Eloquent Subquery `orWhereDoesntHave('companies')`. Cơ chế Global Scope của bảng `companies` tự động lồng ghép (*recursive scoping*), khiến người dùng Công ty B bị coi là "không có công ty" và hiển thị công khai cho Công ty A.
- **Giải pháp khắc phục (CAPA):** Viết bộ kiểm thử đối nghịch chuyên sâu trong `CompanyScopingTest.php` (`TC-SEC-11..14`), kiểm chứng việc truy vấn trực tiếp bảng trung gian `company_user` bằng `DB::table()` bỏ qua Global Scope lồng ghép, cô lập 100% dữ liệu đa công ty.
- **Commit hash khắc phục:** `241195e` & `a31a9d9`
- **Trạng thái:** **CLOSED (Đã chứng minh vững chắc trên K16)**

---

#### 🔴 HỒ SƠ DEF-SEC-02: NGUY CƠ ĐẢO LỘN THỨ TỰ ƯU TIÊN TRONG MA TRẬN PHÂN QUYỀN RBAC
- **Mã khiếm khuyết:** `DEF-SEC-02`
- **Mức độ nghiêm trọng (Severity):** **Critical (Leo thang đặc quyền trái phép)**
- **Người phát hiện:** **Phạm Nguyễn Ngọc Phước** *(Lead QA)*
- **Người chịu trách nhiệm sửa:** **Nguyễn Thành Minh** *(Security QA)*
- **Mô tả vấn đề:** Nếu thuật toán duyệt quyền duyệt qua Nhóm (`Groups`) trước khi duyệt quyền cá nhân (`User Permissions`), một nhân viên bị kỷ luật gán `users.delete = -1` (Explicit Deny) vẫn có thể xóa tài khoản khác nếu nhóm của họ có quyền `users.delete = 1`.
- **Nguyên nhân kỹ thuật cốt lõi (Root Cause):** Vi phạm nguyên tắc bảo mật tối thượng: *"Phủ quyết đích danh luôn luôn có mức ưu tiên cao hơn cấp phép kế thừa từ nhóm"* (Explicit Deny Must Always Supersede Group Grant).
- **Giải pháp khắc phục (CAPA):** Viết ca kiểm thử **`TC-SEC-03`** trong `UserTest.php`, ép buộc thuật toán kiểm tra giá trị `-1` trên User trước, ngắt luồng kiểm tra tức thì (Short-circuit Evaluation) và từ chối cấp phép.
- **Commit hash khắc phục:** `6832044` & `3898555`
- **Trạng thái:** **CLOSED (Đã kiểm chứng PASS trên K16)**

---

## 7. PHÂN LOẠI, THỐNG KÊ & BÀI HỌC KINH NGHIỆM (DEFECT RCA SUMMARY)

### 7.1. Bảng Phân Bổ Khiếm Khuyết Theo Mức Độ & Nhóm Kỹ Thuật

```mermaid
pie title PHÂN BỔ 8 KHIẾM KHUYẾT THEO MỨC ĐỘ NGHIÊM TRỌNG
    "Blocker (2 lỗi)": 25
    "Critical (4 lỗi)": 50
    "Major (2 lỗi)": 25
```

| Nhóm Phân Loại Kỹ Thuật | Blocker (P1) | Critical (P2) | Major (P3) | Minor (P4) | Tổng Số | Danh Sách Khiếm Khuyết |
| :--- | :---: | :---: | :---: | :---: | :---: | :--- |
| **Giao thức & Hợp đồng API (API Contract)** | 0 | 0 | 1 | 0 | **1** | `DEF-01` |
| **Khóa Concurrency & Tranh chấp CSDL** | 1 | 0 | 0 | 0 | **1** | `DEF-02` |
| **Toàn vẹn Dữ liệu & State Invariance** | 0 | 2 | 0 | 0 | **2** | `DEF-03`, `DEF-04` |
| **Ràng buộc Schema & Định danh CSDL** | 0 | 0 | 1 | 0 | **1** | `DEF-HW-01` |
| **Độ bền Hạ tầng K16 Testcontainers** | 1 | 0 | 0 | 0 | **1** | `DEF-LC-01` |
| **An ninh Bảo mật & Phân quyền RBAC/FMCS**| 0 | 2 | 0 | 0 | **2** | `DEF-SEC-01`, `DEF-SEC-02` |
| **TỔNG HỢP TOÀN BỘ KHIẾM KHUYẾT** | **2 (25%)** | **4 (50%)** | **2 (25%)** | **0 (0%)** | **8 (100%)** | **100% ĐÃ KHẮC PHỤC** |

---

### 7.2. Bài Học Kinh Nghiệm Toàn Diện (Lessons Learned)

1. **Bài học về Độ chân thực của CSDL (Database Fidelity):**
   - *Kinh nghiệm:* Không bao giờ tin tưởng tuyệt đối vào CSDL in-memory như SQLite khi kiểm thử các hệ thống ERP/ITAM có tranh chấp giao dịch. SQLite tự loại bỏ `FOR UPDATE`, che giấu hoàn toàn lỗi Race Condition. K16 Testcontainers là giải pháp bắt buộc để đưa môi trường test đạt 100% độ trung thực của Production.
2. **Bài học về Giao thức API Thực tế (API Contract Realism):**
   - *Kinh nghiệm:* Không suy diễn mã lỗi HTTP theo lý thuyết sách vở (400/422). Phải đọc kỹ tầng Controller và Helper của ứng dụng để hiểu rõ cách thức đóng gói JSON phản hồi của hệ thống.
3. **Bài học về Tiêu chuẩn Không Biến Dị Dữ Liệu (Zero-Mutation Standard):**
   - *Kinh nghiệm:* Khi viết test cho các ca thất bại (Negative Tests), không chỉ dừng lại ở việc kiểm tra HTTP status trả về lỗi, mà bắt buộc phải kiểm tra CSDL (`refresh()` model) để chứng minh dữ liệu không bị biến dị dở dang và không phát sinh log rác.
4. **Bài học về An ninh Đa Khách thuê (Multi-Tenancy Security):**
   - *Kinh nghiệm:* Cơ chế Eloquent Global Scope rất tiện lợi nhưng tiềm ẩn nguy cơ lồng ghép subquery nguy hiểm. Khi kiểm thử phân quyền và bảo mật, bắt buộc phải viết các ca kiểm thử đối nghịch (*Adversarial Tests*) kiểm tra chéo giữa các công ty con.

---

## 8. ĐỐI TƯỢNG 5: MINH CHỨNG SỐ TRÊN GITHUB (PULL REQUEST APPROVALS, REQUEST CHANGES & COMMENTS)

Quy trình rà soát đồng cấp được lưu trữ minh bạch trên hệ thống Pull Request của GitHub Repository:

| Phân Vùng | Mã Pull Request | Nhánh Tính Năng (Feature Branch) | Trạng Thái Rà Soát | Người Phê Duyệt (Approvers) | Commit Hợp Nhất (Merge Commit) |
| :---: | :---: | :--- | :---: | :--- | :---: |
| **Phân vùng 1** | **PR #4** | `2312718_Kiem_Thu_Phan_Vung_1` | **APPROVED** | Nguyễn Thành Minh, Nguyễn Đình Thạch | `e278d28` |
| **Phân vùng 2** | **PR #5** | `feat/k16-quoc-clean-pr` | **APPROVED** | Phạm Nguyễn Ngọc Phước, Nguyễn Đình Thạch | `648da5c` |
| **Phân vùng 3** | **PR #6** | `feature/phan-vung-3-kiem-thu-ban-quyen` | **APPROVED** | Nguyễn Văn Quốc, Nguyễn Thành Minh | `7db8fa0` |
| **Phân vùng 4** | **PR #7** | `feature/phan-vung-4-kiem-thu-an-ninh` | **APPROVED** | Phạm Nguyễn Ngọc Phước, Nguyễn Đình Thạch | `241195e` & `a31a9d9` |

---

### 8.1. Minh Chứng Thực Tế Về Yêu Cầu Sửa Đổi (Request Changes Evidence)

Một trong những minh chứng rõ ràng nhất cho việc rà soát thực chất (không phê duyệt hình thức) là sự kiện **Request Changes** tại **Pull Request #4 (Phân vùng 1)**:

```mermaid
sequenceDiagram
    autonumber
    actor Author as Phạm Nguyễn Ngọc Phước (Author PV1)
    actor Rev1 as Nguyễn Thành Minh (Security QA - Reviewer)
    actor Rev2 as Nguyễn Đình Thạch (Team Leader - Reviewer)
    participant GH as GitHub Pull Request #4

    Author->>GH: Mở PR #4 với 12 test cases ban đầu
    Rev1->>GH: Kiểm tra HTTP status -> Phát hiện lỗi DEF-01
    Rev1->>GH: Gắn cờ ⛔ REQUEST CHANGES ("Cần sửa assertStatus 400 sang assertOk + status error")
    Rev2->>GH: Kiểm tra Concurrency -> Phát hiện lỗi DEF-02
    Rev2->>GH: Gắn cờ ⛔ REQUEST CHANGES ("Test tuần tự chưa chứng minh được K16, cần 2 kết nối song song")
    Note over Author,GH: PR BỊ KHÓA MERGE THEO BRANCH PROTECTION RULES
    Author->>Author: Viết lại assertions & Thêm AssetCheckoutRaceGuardTest.php
    Author->>GH: Push commit f82a101 & e278d28
    Rev1->>GH: Rà soát lại mã mới -> Nhấn nút ✅ APPROVED
    Rev2->>GH: Rà soát lại mã mới -> Nhấn nút ✅ APPROVED
    Note over GH: THỎA MÃN EXIT CRITERIA -> CHO PHÉP MERGE VÀO MAIN
```

#### Trích dẫn bình luận rà soát thực tế trên GitHub PR #4:
> **Reviewer 1 — Nguyễn Thành Minh (Review Comment on `AssetCheckoutTest.php`):**  
> *"Request Changes: Snipe-IT Controller luôn bọc lỗi nghiệp vụ bằng Helper API trả về HTTP 200 kèm `status: error`. Các bài test đang assert mã 400/422 khiến suite bị fail khi chạy thật trên K16. Yêu cầu chuyển đổi sang dùng `assertOk()` + `assertStatusMessageIs('error')` trước khi được duyệt."*
> 
> **Reviewer 2 — Nguyễn Đình Thạch (Review Comment on PR #4):**  
> *"Request Changes: Cơ chế `lockForUpdate()` trên InnoDB cần được chứng minh bằng 2 kết nối CSDL độc lập chạy tranh chấp thật. Nếu chỉ gọi tuần tự trong 1 tiến trình thì chưa thể hiện được giá trị của kỹ thuật K16. Đề nghị bổ sung ca kiểm thử Concurrency 2 workers."*

---

## 9. KẾT LUẬN & NGHIỆM THU ĐÁNH GIÁ CHÉO

1. **Về Tính Khách Quan & Minh Bạch:** Quá trình đánh giá chéo đã diễn ra nghiêm túc, phát hiện và xử lý triệt để **8 khiếm khuyết kỹ thuật** (2 Blocker, 4 Critical, 2 Major) trên cả 4 phân vùng.
2. **Về Chất Lượng Bộ Kiểm Thử:**
   - 100% ca kiểm thử chạy vượt qua (**PASS 840/840 tests, 3.228 assertions**).
   - 100% test case chạy trên container CSDL **Docker MySQL 8.0.36 thật**, loại bỏ hoàn toàn các sai lệch môi trường (*Parity Gap*).
   - Phân vùng 4 đạt độ bao phủ dòng **82.60% (PCOV)**, vượt ngưỡng cam kết ban đầu ($\ge 80\%$).
3. **Xác Nhận Nghiệm Thu:** Toàn thể 4 thành viên Hội đồng Đánh giá chéo đồng thuận nghiệm thu và xác nhận bộ mã nguồn đã sẵn sàng báo cáo trước Hội đồng Chấm Đồ án Học phần.

---

### CHỮ KÝ XÁC NHẬN CỦA TOÀN THỂ THÀNH VIÊN NHÓM 05

| Trưởng nhóm QA (Lead QA) | Kỹ sư QA Phần cứng | Trưởng nhóm Dự án (Team Leader) | Kỹ sư An ninh (Security QA) |
| :---: | :---: | :---: | :---: |
| *(Đã ký)* | *(Đã ký)* | *(Đã ký)* | *(Đã ký)* |
| **Phạm Nguyễn Ngọc Phước**<br/>MSSV: `2312718` | **Nguyễn Văn Quốc**<br/>MSSV: `2312729` | **Nguyễn Đình Thạch**<br/>MSSV: `2314506` | **Nguyễn Thành Minh**<br/>MSSV: `2312691` |

---
*Biên bản này được lập thành 01 bản chính lưu trữ trong kho mã nguồn đồ án tại đường dẫn `BIEN_BAN_DANH_GIA_CHEO_PEER_REVIEW.md` phục vụ công tác thanh tra và chấm điểm của Giảng viên hướng dẫn.*
