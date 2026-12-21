<div class="modal fade" id="hop-de-nghi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST" action="{{ route('yeu-cau.store') }}">
            @csrf
            <input type="hidden" name="don_vi_id" value="{{ $donViId }}">
            <input type="hidden" name="quyet_toan_id" value="{{ $phieuId }}">
            <input type="hidden" name="loai" value="sua_ty_le_lop">

            <div class="modal-header"><h5 class="modal-title"><i class="bi bi-percent me-1"></i>Đề nghị sửa %</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-body-secondary mb-2">Chỉ admin được sửa %. Đề nghị được gửi tới admin; khi được duyệt, hệ thống tự cập nhật đúng số đề nghị và báo lại cho anh/chị để tính lại phiếu.</p>
                <div class="mb-3 o-ma-lop d-none"><label class="form-label fw-semibold">Mã lớp cần thêm</label><input name="ma_lop" class="form-control text-uppercase" placeholder="vd TE124411"></div>
                <div class="mb-2 dong-hien-tai"><span class="text-body-secondary">Đối tượng:</span> <b class="doi-tuong"></b> · <span class="text-body-secondary">% hiện tại:</span> <b class="hien-tai"></b></div>
                <div class="mb-3"><label class="form-label fw-semibold">% đề nghị</label><input name="ty_le_de_nghi" class="form-control" required placeholder="ví dụ 17 hoặc 17,5"></div>
                <div><label class="form-label fw-semibold">Lý do</label><textarea name="ly_do" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button class="btn btn-primary"><i class="bi bi-send me-1"></i>Gửi đề nghị</button></div>
        </form>
    </div>
</div>
<script>
document.getElementById('hop-de-nghi').addEventListener('show.bs.modal', function (e) {
    const b = e.relatedTarget, f = this.querySelector('form');
    const themLop = b.dataset.loai === 'them_lop';
    f.loai.value = b.dataset.loai; f.ma_lop.value = b.dataset.maLop || '';
    this.querySelector('.o-ma-lop').classList.toggle('d-none', !themLop); f.ma_lop.required = themLop;
    this.querySelector('.dong-hien-tai').classList.toggle('d-none', themLop);
    this.querySelector('.modal-title').innerHTML = themLop ? '<i class="bi bi-plus-lg me-1"></i>Đề nghị thêm lớp vào đơn vị' : '<i class="bi bi-percent me-1"></i>Đề nghị sửa %';
    this.querySelector('.doi-tuong').textContent = b.dataset.loai === 'sua_ty_le_thi' ? '% thi của đơn vị' : 'Lớp ' + b.dataset.maLop;
    this.querySelector('.hien-tai').textContent = (parseInt(b.dataset.tyLe) / 100).toLocaleString('vi-VN') + '%';
});
</script>
