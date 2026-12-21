# Quy trình quyết toán

| Trạng thái | Kế toán làm được |
|---|---|
| **Nháp** | Tính lại, sửa ghi chú, xóa phiếu, **Gửi ĐVLK** |
| **Chờ ĐVLK xác nhận** | **Thu hồi về nháp** (ghi lý do, ĐVLK nhận email) |
| **ĐVLK đã xác nhận** | **Xác nhận đã chi** (ghi ngày chi) hoặc Thu hồi |
| **Hoàn tất** | Thêm **khoản chi bổ sung**, tạo **Phiếu bổ sung** |

- ĐVLK không bao giờ thấy phiếu Nháp.
- ĐVLK bấm *ĐVLK yêu cầu điều chỉnh* → phiếu về lại **Nháp** kèm lý do.
- Phiếu đã Hoàn tất chỉ **admin** mở lại được.

## Số phiếu

- Học phí: `QTHP-<mã ĐV>-<TX|VL>-<2526>-D<đợt>`, ví dụ `QTHP-TE-TX-2526-D3`.
- Thi: `QTTHI-<mã ĐV>-TT-<NHHK>`, ví dụ `QTTHI-TN-TT-20252`.
- Phiếu bổ sung thêm `-BS1`, `-BS2`…
