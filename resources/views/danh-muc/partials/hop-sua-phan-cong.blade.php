<div class="modal fade" id="hop-sua-pc" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST">@csrf @method('PUT')
            <div class="modal-header"><h5 class="modal-title">Sửa lớp <span class="ma"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-2">
                    <div class="col-4"><label class="form-label fw-semibold">%</label><input name="ty_le" class="form-control" required></div>
                    <div class="col-5"><label class="form-label fw-semibold">Số hợp đồng</label><input name="so_hop_dong" class="form-control"></div>
                    <div class="col-3"><label class="form-label fw-semibold">Năm</label><input name="nam_hop_dong" class="form-control"></div>
                </div>
                <div class="mt-3"><label class="form-label fw-semibold">Lý do</label><textarea name="ly_do" class="form-control" rows="2" required></textarea>
                    <div class="form-text">Mọi thay đổi % đều được ghi lịch sử. Phiếu đã lưu không tự đổi; phiếu Nháp cần bấm "Tính lại".</div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-danger me-auto nut-go" title="Gỡ lớp khỏi đơn vị này"><i class="bi bi-trash me-1"></i>Gỡ khỏi đơn vị</button>
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
<script>
(function () {
    const m = document.getElementById('hop-sua-pc');
    m.addEventListener('show.bs.modal', e => {
        const b = e.relatedTarget, f = m.querySelector('form');
        f.action = b.dataset.url; m.querySelector('.ma').textContent = b.dataset.ma;
        f.ty_le.value = b.dataset.tyLe; f.so_hop_dong.value = b.dataset.soHd || ''; f.nam_hop_dong.value = b.dataset.namHd || ''; f.ly_do.value = '';
        f.querySelector('input[name=_method]').value = 'PUT';
    });
    m.querySelector('.nut-go').addEventListener('click', () => {
        const f = m.querySelector('form');
        if (!f.ly_do.value.trim()) { f.ly_do.focus(); thongBao('Gỡ lớp phải ghi lý do.', 'warning'); return; }
        if (!confirm('Gỡ lớp ' + m.querySelector('.ma').textContent + ' khỏi đơn vị? Tiền của lớp sẽ không còn tính cho đơn vị này ở các phiếu sau.')) return;
        f.querySelector('input[name=_method]').value = 'DELETE'; f.submit();
    });
})();
</script>
