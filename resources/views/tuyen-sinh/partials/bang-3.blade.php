{{-- BẢNG 3: bảng thanh toán bổ sung (chỉ tạo/xóa được ở bước "Nhập thông tin ban đầu"). --}}
@php $b3 = $kq['bang3']; $tien = fn ($v) => \App\Support\DinhDang::tien($v); @endphp

@if (! $tt->co_bang_bo_sung)
    <div class="text-center" style="padding:30px 0">
        <p class="text-muted">Bộ thanh toán này chưa có bảng thanh toán bổ sung.</p>
        @if ($tt->trang_thai->choPhepTaoXoaBangBoSung())
            <button type="submit" name="hanh_dong" value="tao_bang_bo_sung" class="btn btn-primary">
                <i class="fa fa-plus-circle"></i> Tạo bảng thanh toán bổ sung
            </button>
            <p class="help-block">Các thay đổi đang nhập ở các bảng khác sẽ được lưu cùng lúc.</p>
        @else
            <p class="text-muted"><i class="fa fa-lock"></i> Chỉ tạo được ở bước "Nhập thông tin ban đầu".</p>
        @endif
    </div>
@else
    <div class="table-responsive">
    <table class="table table-bordered bang-thanh-toan" id="bang-bo-sung">
        <thead>
        <tr>
            <th style="width:40px">TT</th><th>Họ và tên</th><th>CCCD</th><th>MST</th><th>Nội dung công việc</th>
            <th>Định mức/SV</th><th>Số lượng SV</th><th>Thành tiền</th><th>Thuế TNCN</th><th>Thực nhận</th>
            <th>Ngân hàng</th><th>Số tài khoản</th><th style="width:36px"></th>
        </tr>
        </thead>
        <tbody data-chi-so-tiep="{{ count($dongBoSung) }}">
            <tr class="dong-trong"><td colspan="13" class="text-center text-muted">Chưa có người nhận. Bấm "Thêm người".</td></tr>
            @foreach ($dongBoSung as $i => $d)
                @include('tuyen-sinh.partials.dong-bo-sung', ['i' => $i, 'd' => $d])
            @endforeach
        </tbody>
        <tfoot>
        <tr class="dong-tong">
            <td colspan="7" class="text-center"><b>TỔNG CỘNG:</b> <small class="text-muted">Khóa tuyển sinh: <span class="js-nhac-khoa">{{ $tt->khoa_tuyen_sinh }}</span></small></td>
            <td class="text-right"><b class="js-tong-3">{{ $tien($b3['tong_thanh_tien']) }}</b></td>
            <td class="text-right"><b class="js-thue-3">{{ $tien($b3['tong_thue_tncn']) }}</b></td>
            <td class="text-right"><b class="js-thuc-nhan-3">{{ $tien($b3['tong_thuc_nhan']) }}</b></td>
            <td colspan="3"></td>
        </tr>
        <tr>
            <td colspan="13"><i>Tổng số tiền thực nhận viết bằng chữ: <span class="js-bang-chu-3">{{ $b3['bang_chu'] }}</span></i></td>
        </tr>
        </tfoot>
    </table>
    </div>
    @if ($choSua)
        <button type="button" class="btn btn-default btn-sm js-them-dong" data-loai="bo_sung"><i class="fa fa-plus"></i> Thêm người</button>
    @endif
    <p class="help-block">Thuế TNCN nhập tay (bản demo). Thực nhận = Thành tiền − Thuế TNCN.</p>

    @if ($tt->trang_thai->choPhepTaoXoaBangBoSung())
        <hr>
        <button type="submit" name="hanh_dong" value="xoa_bang_bo_sung" class="btn btn-danger btn-sm"
                data-xac-nhan="Xóa bảng thanh toán bổ sung và toàn bộ các dòng trong bảng?">
            <i class="fa fa-trash"></i> Xóa bảng bổ sung
        </button>
    @endif
@endif
