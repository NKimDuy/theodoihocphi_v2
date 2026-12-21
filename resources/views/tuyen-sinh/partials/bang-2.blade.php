{{-- BẢNG 2: chi tiết họ tên từng người được thanh toán. --}}
@php $b2 = $kq['bang2']; $tien = fn ($v) => \App\Support\DinhDang::tien($v); @endphp

<div class="d-flex flex-wrap align-items-center gap-2 nhom-ngang" style="margin-bottom:10px">
    <div class="mb-3 @error('ty_le_quan_ly') has-error @enderror">
        <label>Tỷ lệ chi phí quản lý (phần I):</label>
        <input type="text" name="ty_le_quan_ly" class="form-control form-control-sm text-end" style="width:80px" maxlength="6" placeholder="5"
               value="{{ old('ty_le_quan_ly', $hienTyLe($tt->ty_le_quan_ly)) }}"> %
        <span class="text-muted"> × Tổng học phí học kỳ đầu tiên {{ $tien($tt->tong_hoc_phi) }} = Tổng (I)</span>
    </div>
</div>

<h4 class="tieu-de-phan">I. Mức chi phí quản lý</h4>
<div class="table-responsive">
<table class="table table-bordered bang-thanh-toan" id="bang-quan-ly">
    <thead>
    <tr>
        <th style="width:40px">TT</th><th>Họ và tên</th><th>CCCD</th><th>MST</th><th>Chức vụ</th>
        <th>Mức chi cho nhân sự</th><th>Ngân hàng</th><th>Số tài khoản</th><th style="width:36px"></th>
    </tr>
    </thead>
    <tbody data-chi-so-tiep="{{ count($dongQuanLy) }}">
        <tr class="dong-trong"><td colspan="9" class="text-center text-muted">Chưa có người nhận. Bấm "Thêm người".</td></tr>
        @foreach ($dongQuanLy as $i => $d)
            @include('tuyen-sinh.partials.dong-quan-ly', ['i' => $i, 'd' => $d])
        @endforeach
    </tbody>
    <tfoot>
    <tr class="dong-tong">
        <td colspan="5" class="text-center">
            <b>TỔNG (I):</b>
            <small class="text-muted">= {{ $tien($tt->tong_hoc_phi) }} × <span class="js-ty-le-quan-ly-hien">{{ \App\Support\DinhDang::tyLe($tt->ty_le_quan_ly) }}</span>
                — Khóa tuyển sinh: <span class="js-nhac-khoa">{{ $tt->khoa_tuyen_sinh }}</span></small>
        </td>
        <td class="text-end"><b class="js-tong-quan-ly">{{ $tien($b2['tong_quan_ly']) }}</b></td>
        <td colspan="3" class="js-trang-thai-phan-bo">
            Đã phân bổ: <b class="js-da-phan-bo">{{ $tien($b2['da_phan_bo_quan_ly']) }}</b> —
            Còn lại: <b class="js-chua-phan-bo">{{ $tien($b2['chua_phan_bo_quan_ly']) }}</b>
        </td>
    </tr>
    </tfoot>
</table>
</div>
@if ($choSua)
    <button type="button" class="btn btn-default btn-sm js-them-dong" data-loai="quan_ly"><i class="bi bi-plus-lg"></i> Thêm người (phần I)</button>
@endif
<p class="form-text">Mức chi của từng người nhập tay; tổng các dòng phải bằng Tổng (I) thì mới "Hoàn tất và gửi" được.</p>

<h4 class="tieu-de-phan">II. Mức chi phụ trách tư vấn tuyển sinh</h4>
<div class="table-responsive">
<table class="table table-bordered bang-thanh-toan" id="bang-tu-van">
    <thead>
    <tr>
        <th style="width:40px">TT</th><th>Họ và tên</th><th>CCCD</th><th>MST</th><th>Chức vụ</th>
        <th>Định mức/SV</th><th>Số lượng SV</th><th>Thành tiền</th><th>Ngân hàng</th><th>Số tài khoản</th><th style="width:36px"></th>
    </tr>
    </thead>
    <tbody data-chi-so-tiep="{{ count($dongTuVan) }}">
        <tr class="dong-trong"><td colspan="11" class="text-center text-muted">Không có (phần II sẽ không in ra).</td></tr>
        @foreach ($dongTuVan as $i => $d)
            @include('tuyen-sinh.partials.dong-tu-van', ['i' => $i, 'd' => $d])
        @endforeach
    </tbody>
    <tfoot>
    <tr class="dong-tong">
        <td colspan="7" class="text-center"><b>TỔNG (II):</b></td>
        <td class="text-end"><b class="js-tong-tu-van">{{ $tien($b2['tong_tu_van']) }}</b></td>
        <td colspan="3"></td>
    </tr>
    <tr class="dong-tong">
        <td colspan="7" class="text-center"><b>TỔNG CỘNG (I + II):</b></td>
        <td class="text-end"><b class="js-tong-cong-2">{{ $tien($b2['tong_cong']) }}</b></td>
        <td colspan="3"></td>
    </tr>
    <tr>
        <td colspan="11"><i>Tổng số tiền viết bằng chữ: <span class="js-bang-chu-2">{{ $b2['bang_chu'] }}</span></i></td>
    </tr>
    </tfoot>
</table>
</div>
@if ($choSua)
    <button type="button" class="btn btn-default btn-sm js-them-dong" data-loai="tu_van"><i class="bi bi-plus-lg"></i> Thêm người (phần II)</button>
@endif
