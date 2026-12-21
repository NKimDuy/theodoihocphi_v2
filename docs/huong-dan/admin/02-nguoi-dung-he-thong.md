# Người dùng và hệ thống

## Người dùng

- **Thêm người dùng**: vai trò; với ĐVLK thì thêm chức danh và đơn vị. Tick "Gửi email link đặt mật khẩu". Admin không bao giờ biết mật khẩu.
- **Quyền thêm**: *Xem doanh thu*, *Xem thống kê*. Có thể cấp hoặc thu hàng loạt ở danh sách.
- **Khóa**: người dùng bị đăng xuất ngay.
- **Đăng nhập thay**: xem hệ thống đúng như người đó thấy. Thanh vàng phía trên có nút trở về. Hệ thống ghi nhật ký lúc vào và lúc ra.

## Kiểm tra API

Gọi thử từng API với tham số tùy chọn, xem bảng, JSON đã chuẩn hóa và JSON thô, thời gian. Token luôn ẩn. Mọi lần gọi đều ghi nhật ký.

## Hệ thống

- Người ký trên mẫu in: đổi xong chỉ áp cho phiếu Hoàn tất sau đó.
- **Bảo trì**: người khác thấy trang bảo trì, trình duyệt của admin vẫn vào được.
- **Xóa cache**: dùng khi dữ liệu API vừa thay đổi mà màn hình chưa cập nhật.
