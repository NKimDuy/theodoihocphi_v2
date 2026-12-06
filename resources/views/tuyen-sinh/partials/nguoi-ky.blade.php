{{-- Người ký: 4 chức danh cố định, chỉ nhập họ tên; ngày lập mặc định hôm nay, cho sửa. Dùng chung cho cả 3 bảng. --}}
<div class="row">
    <div class="col-md-3 form-group @error('ngay_lap') has-error @enderror">
        <label>Ngày lập bảng <span class="text-red">*</span></label>
        <input type="date" name="ngay_lap" class="form-control" value="{{ old('ngay_lap', $tt->ngay_lap->format('Y-m-d')) }}">
        <p class="help-block">In ra: <i>{{ \App\Support\DinhDang::dongNgayThang($tt->ngay_lap) }}</i></p>
    </div>
</div>
<div class="row">
    @foreach (['ky_ban_giam_hieu' => 'Ban Giám Hiệu', 'ky_phu_trach_ke_toan' => 'Phụ trách kế toán',
               'ky_lanh_dao_don_vi' => 'Lãnh đạo đơn vị', 'ky_nguoi_lap_bang' => 'Người lập bảng'] as $truong => $chucDanh)
        <div class="col-md-3 form-group @error($truong) has-error @enderror">
            <label>{{ $chucDanh }}</label>
            <input type="text" name="{{ $truong }}" class="form-control" maxlength="100" placeholder="Họ và tên người ký"
                   value="{{ old($truong, $tt->{$truong}) }}">
        </div>
    @endforeach
</div>
<p class="text-muted"><i class="fa fa-info-circle"></i> Có thể để trống họ tên nếu chỉ ký tay trên bản in.</p>
