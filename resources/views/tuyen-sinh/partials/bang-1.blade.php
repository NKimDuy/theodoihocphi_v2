{{-- BẢNG 1: BẢNG THANH TOÁN PHÍ DỊCH VỤ (tổng hợp cho đơn vị). Ô trắng: nhập tay; ô xám: hệ thống tự tính. --}}
@php $b1 = $kq['bang1']; @endphp
<p class="chu-thich"><span class="o-mau o-nhap"></span> nhập tay &nbsp; <span class="o-mau o-tu-dong"></span> tự tính (xem trước khi gõ; khi Lưu server tính lại)</p>

<div class="table-responsive">
<table class="table table-bordered bang-thanh-toan" id="bang-tong-hop">
    <thead>
    <tr>
        <th>TT</th><th>Đơn vị</th><th>MST</th><th>Nội dung công việc</th><th>Khóa tuyển sinh</th>
        <th>Tổng số SV đã tuyển</th><th>Tổng học phí học kỳ đầu tiên</th><th>Tỷ lệ (%)</th><th>Mức chi cho đơn vị</th>
        <th>Mức chi cho nhân sự phụ trách tuyển sinh (<span class="js-dinh-muc-tieu-de">{{ \App\Support\DinhDang::tien($tt->dinh_muc_nhan_su) }}</span>/SV)</th>
        <th>Mức chi còn lại cho đơn vị</th><th>Ngân hàng</th><th>Số tài khoản</th>
    </tr>
    </thead>
    <tbody>
    <tr>
        <td class="text-center">1</td>
        <td class="o-tu-dong js-nhac-ten-dvlk">{{ old('ten_dvlk', $tt->ten_dvlk) }}</td>
        <td class="@error('mst') has-error @enderror"><input type="text" name="mst" class="form-control form-control-sm" maxlength="20" value="{{ old('mst', $tt->mst) }}" placeholder="10 hoặc 13 số"></td>
        <td class="o-tu-dong js-nhac-noi-dung">{{ old('noi_dung_cong_viec', $tt->noi_dung_cong_viec) }}</td>
        <td class="o-tu-dong js-nhac-khoa">{{ old('khoa_tuyen_sinh', $tt->khoa_tuyen_sinh) }}</td>
        <td class="o-tu-dong text-center">{{ $b1['so_sinh_vien'] }}</td>
        <td class="o-tu-dong text-end">{{ \App\Support\DinhDang::tien($b1['tong_hoc_phi']) }}</td>
        <td class="@error('ty_le_don_vi') has-error @enderror" style="min-width:80px">
            <input type="text" name="ty_le_don_vi" class="form-control form-control-sm text-end" maxlength="6" placeholder="20"
                   value="{{ old('ty_le_don_vi', $hienTyLe($tt->ty_le_don_vi)) }}">
        </td>
        <td class="o-tu-dong text-end js-muc-chi-don-vi">{{ \App\Support\DinhDang::tien($b1['muc_chi_don_vi']) }}</td>
        <td class="o-tu-dong text-end js-muc-chi-nhan-su">{{ \App\Support\DinhDang::tien($b1['muc_chi_nhan_su']) }}</td>
        <td class="o-tu-dong text-end js-muc-chi-con-lai">{{ \App\Support\DinhDang::tien($b1['muc_chi_con_lai']) }}</td>
        <td class="@error('ngan_hang') has-error @enderror" style="min-width:170px"><input type="text" name="ngan_hang" class="form-control form-control-sm" maxlength="255" placeholder="BIDV - Chi nhánh Bà Rịa" value="{{ old('ngan_hang', $tt->ngan_hang) }}"></td>
        <td class="@error('so_tai_khoan') has-error @enderror" style="min-width:140px"><input type="text" name="so_tai_khoan" class="form-control form-control-sm" maxlength="30" value="{{ old('so_tai_khoan', $tt->so_tai_khoan) }}"></td>
    </tr>
    </tbody>
    <tfoot>
    <tr class="dong-tong">
        <td colspan="8" class="text-center"><b>TỔNG CỘNG:</b></td>
        <td class="text-end"><b class="js-muc-chi-don-vi">{{ \App\Support\DinhDang::tien($b1['muc_chi_don_vi']) }}</b></td>
        <td class="text-end"><b class="js-muc-chi-nhan-su">{{ \App\Support\DinhDang::tien($b1['muc_chi_nhan_su']) }}</b></td>
        <td class="text-end"><b class="js-muc-chi-con-lai">{{ \App\Support\DinhDang::tien($b1['muc_chi_con_lai']) }}</b></td>
        <td colspan="2"></td>
    </tr>
    <tr>
        <td colspan="13"><i>Tổng số tiền viết bằng chữ: <span class="js-bang-chu-1">{{ $b1['bang_chu'] }}</span></i></td>
    </tr>
    </tfoot>
</table>
</div>

<div class="alert alert-danger js-con-lai-am hidden"><i class="bi bi-exclamation-triangle"></i> Mức chi nhân sự tuyển sinh đang lớn hơn mức chi cho đơn vị (mức chi còn lại bị âm).</div>

<div class="d-flex flex-wrap align-items-center gap-2 nhom-ngang">
    <div class="mb-3 @error('dinh_muc_nhan_su') has-error @enderror">
        <label>Định mức chi nhân sự phụ trách tuyển sinh:</label>
        <input type="text" name="dinh_muc_nhan_su" class="form-control form-control-sm text-end o-tien" style="width:120px"
               value="{{ $hienTien(old('dinh_muc_nhan_su', $tt->dinh_muc_nhan_su)) }}"> đồng / sinh viên
        <span class="ms-1 text-muted">(mặc định 300.000)</span>
    </div>
</div>
