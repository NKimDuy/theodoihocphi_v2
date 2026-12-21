<div class="modal fade" id="hop-xac-nhan" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header"><h5 class="modal-title">Xác nhận</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="noi-dung mb-2"></div>
                <div class="khung-ly-do d-none">
                    <label class="form-label fw-semibold">Lý do <span class="text-danger">*</span></label>
                    <textarea class="form-control" rows="3" placeholder="Ghi rõ lý do…"></textarea>
                    <div class="invalid-feedback">Vui lòng ghi lý do.</div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button type="button" class="btn btn-primary nut-dong-y">Đồng ý</button></div>
        </div>
    </div>
</div>

<div class="modal fade" id="hop-tien-trinh" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header"><h5 class="modal-title">Đang lấy dữ liệu</h5></div>
            <div class="modal-body">
                <div class="progress mb-2" style="height: 1.25rem"><div class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%">0%</div></div>
                <div class="chu-tien-trinh mb-2 small"></div>
                <div class="tien-trinh-nhat-ky"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light nut-dong d-none" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary nut-thu-lai d-none"><i class="bi bi-arrow-repeat me-1"></i>Thử lại</button>
            </div>
        </div>
    </div>
</div>

<div class="toast-container position-fixed top-0 end-0 p-3" id="khung-toast" style="z-index: 1090"></div>
