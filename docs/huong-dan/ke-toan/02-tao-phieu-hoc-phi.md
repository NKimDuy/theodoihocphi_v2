# Tạo phiếu quyết toán học phí

1. Menu **Quyết toán học phí** → **Tạo phiếu**.
2. Chọn **đơn vị**, **hệ** (TX hoặc VL), **năm học**, **đợt**:
   - Đợt 1: 01/12 – 31/03 · Đợt 2: 01/04 – 31/07 · Đợt 3: 01/08 – 30/11.
3. Bấm **Lấy dữ liệu và tính**. Hệ thống gọi API từng tháng, có thanh tiến độ; tháng nào lỗi tự thử lại, vẫn lỗi thì có nút *Thử lại*. Chưa đủ dữ liệu thì không tạo phiếu.
4. Màn hình **xem trước** (chưa lưu gì):
   - Cảnh báo vàng: lớp đang **0%**, lớp **chưa có trong danh sách** của đơn vị.
   - Thiếu % hay thiếu lớp: bấm **Đề nghị sửa %** / dấu **+** ở dòng lớp chưa có → admin duyệt → quay lại bấm **Lấy lại dữ liệu**.
5. Bấm **Lưu phiếu** → phiếu ở trạng thái **Nháp**.

## Cách tính

- Tiền thuộc **lớp tổ chức môn** (cột MaLop của từng môn), lớp đó phải nằm trong danh sách của đơn vị và đúng hệ.
- Tiền chi mỗi lớp = tổng thu × % (làm tròn đến đồng).
- Chứng từ bắt đầu bằng `TX` không tính. Dòng đã có trong phiếu khác (kể cả hệ thống cũ) không tính lại.
