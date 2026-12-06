{{-- Thông tin in trên đầu cả 3 bảng (nhập tay; sau buổi demo có thể lấy từ thông tin hợp đồng). --}}
<div class="box box-default">
    <div class="box-header with-border">
        <h3 class="box-title"><i class="fa fa-info-circle"></i> Thông tin chung <small>in trên đầu cả 3 bảng</small></h3>
    </div>
    <div class="box-body">
        <div class="row">
            <div class="col-md-6 form-group @error('ten_dvlk') has-error @enderror">
                <label>Tên đơn vị (cách viết khi in) <span class="text-red">*</span></label>
                <input type="text" name="ten_dvlk" class="form-control" maxlength="255" value="{{ old('ten_dvlk', $tt->ten_dvlk) }}">
                <p class="help-block">Lấy từ API khi tạo; có thể sửa cách viết, ví dụ "Trung tâm GDTX tỉnh Bà Rịa - Vũng Tàu".</p>
            </div>
            <div class="col-md-3 form-group @error('noi_dung_cong_viec') has-error @enderror">
                <label>Nội dung công việc (bảng 1) <span class="text-red">*</span></label>
                <input type="text" name="noi_dung_cong_viec" class="form-control" maxlength="255" value="{{ old('noi_dung_cong_viec', $tt->noi_dung_cong_viec) }}">
            </div>
            <div class="col-md-3 form-group @error('nguon_kinh_phi') has-error @enderror">
                <label>Nguồn kinh phí <span class="text-red">*</span></label>
                <input type="text" name="nguon_kinh_phi" class="form-control" maxlength="255" value="{{ old('nguon_kinh_phi', $tt->nguon_kinh_phi) }}">
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 form-group @error('thoi_gian_tuyen_sinh') has-error @enderror">
                <label>Thời gian tuyển sinh</label>
                <input type="text" name="thoi_gian_tuyen_sinh" class="form-control" maxlength="255" placeholder="Tháng 07/2025 đến tháng 04/2026"
                       value="{{ old('thoi_gian_tuyen_sinh', $tt->thoi_gian_tuyen_sinh) }}">
            </div>
            <div class="col-md-4 form-group @error('khoa_tuyen_sinh') has-error @enderror">
                <label>Khóa tuyển sinh</label>
                <input type="text" name="khoa_tuyen_sinh" class="form-control" maxlength="255" placeholder="Đợt 1 NH 2025-2026, 04/2025, 01/2026"
                       value="{{ old('khoa_tuyen_sinh', $tt->khoa_tuyen_sinh) }}">
            </div>
            <div class="col-md-2 form-group @error('so_hop_dong') has-error @enderror">
                <label>Số hợp đồng</label>
                <input type="text" name="so_hop_dong" class="form-control" maxlength="100" placeholder="596/HĐ-ĐHM"
                       value="{{ old('so_hop_dong', $tt->so_hop_dong) }}">
            </div>
            <div class="col-md-2 form-group @error('ngay_hop_dong') has-error @enderror">
                <label>Ngày hợp đồng</label>
                <input type="date" name="ngay_hop_dong" class="form-control" value="{{ old('ngay_hop_dong', $tt->ngay_hop_dong?->format('Y-m-d')) }}">
            </div>
        </div>
        <p class="text-muted" style="margin:0">
            <i class="fa fa-eye"></i> Khi in: <i>{{ $tt->tieuDeThoiGian() }}</i>
            @if ($tt->tieuDeHopDong()) — <i>{{ $tt->tieuDeHopDong() }}</i>@endif
            <small>(theo dữ liệu đã lưu)</small>
        </p>
    </div>
</div>
