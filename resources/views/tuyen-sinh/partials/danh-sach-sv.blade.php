{{-- Danh sách sinh viên đã import + nhập lại danh sách (chỉ ở bước "Nhập thông tin ban đầu"). --}}
@include('tuyen-sinh.partials.ket-qua-import')

@if ($tt->trang_thai->choPhepNhapLaiDanhSach())
    <div class="well well-sm d-flex flex-wrap align-items-center gap-2 nhom-ngang">
        <i class="bi bi-arrow-repeat"></i> <b>Nhập lại danh sách:</b>
        <input type="file" name="file_danh_sach" form="form-nhap-lai" accept=".xlsx" class="form-control form-control-sm" style="display:inline-block;width:auto">
        <button type="submit" form="form-nhap-lai" class="btn btn-warning btn-sm"
                data-xac-nhan="Thay toàn bộ danh sách sinh viên hiện tại bằng file mới? Các số liệu tự tính của 3 bảng sẽ được tính lại.">
            Tải lên và thay thế
        </button>
        <span class="text-muted">Thông tin đã nhập ở các bảng được giữ nguyên.</span>
    </div>
@endif

<div class="table-responsive">
<table class="table table-bordered table-sm table-striped">
    <thead>
    <tr>
        <th class="text-center">STT</th><th>Họ và tên đệm</th><th>Tên</th><th>Kết quả</th><th>Khóa học</th><th>Ngành học</th>
        <th>MSSV</th><th>Học kỳ đầu tiên</th><th class="text-end">Học phí học kỳ đầu tiên</th><th>Tình trạng</th>
    </tr>
    </thead>
    <tbody>
    @foreach ($tt->sinhVien as $sv)
        <tr>
            <td class="text-center">{{ $sv->stt }}</td><td>{{ $sv->ho_dem }}</td><td>{{ $sv->ten }}</td><td>{{ $sv->ket_qua }}</td>
            <td>{{ $sv->khoa_hoc }}</td><td>{{ $sv->nganh_hoc }}</td><td>{{ $sv->mssv }}</td><td>{{ $sv->hoc_ky_dau_tien }}</td>
            <td class="text-end">{{ \App\Support\DinhDang::tien($sv->hoc_phi) }}</td><td>{{ $sv->tinh_trang }}</td>
        </tr>
    @endforeach
    </tbody>
    <tfoot>
    <tr><td colspan="8" class="text-center"><b>TỔNG CỘNG:</b></td><td class="text-end"><b>{{ \App\Support\DinhDang::tien($tt->tong_hoc_phi) }}</b></td><td></td></tr>
    <tr><td colspan="10"><i>Tổng cộng bằng chữ: {{ \App\Services\TuyenSinh\SoThanhChu::tienDongChan($tt->tong_hoc_phi) }}</i></td></tr>
    </tfoot>
</table>
</div>
