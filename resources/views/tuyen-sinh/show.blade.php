@extends('layouts.app')
@use('App\Support\DinhDang')
@use('App\Enums\TrangThaiThanhToan')
@php
    /** @var \App\Models\ThanhToanTuyenSinh $tt */
    $choSua = $tt->trang_thai->choPhepSua();
    // Hiển thị ô tiền: số -> "6.600.000"; giữ nguyên chuỗi người dùng gõ sai để họ thấy và sửa.
    $hienTien = fn ($v) => (is_int($v) || (is_string($v) && ctype_digit($v))) ? DinhDang::tien((int) $v) : $v;
    $hienTyLe = fn ($v) => $v === null ? '' : str_replace('%', '', DinhDang::tyLe($v));
@endphp

@section('title', 'Bảng thanh toán số '.$tt->id)
@section('tieu_de', 'Bảng thanh toán tiền tuyển sinh')
@section('tieu_de_phu', $tt->ten_dvlk)
@section('duong_dan')
    <li><a href="{{ route('tuyen-sinh.index') }}">Quyết toán tuyển sinh</a></li>
    <li class="active">Số {{ $tt->id }}</li>
@endsection

@section('content')
{{-- ============ Thông tin chung + thao tác ============ --}}
<div class="card">
    <div class="card-header">
        <h3 class="card-title">
            Số {{ $tt->id }} — {{ $tt->ten_dvlk }} <small>(mã {{ $tt->ma_dvlk }})</small>
            &nbsp;<span class="label {{ $tt->trang_thai->mauNhan() }}">{{ $tt->trang_thai->nhan() }}</span>
        </h3>
        <div class="card-tools">
            <div class="btn-group">
                <button type="button" class="btn btn-default btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                    <i class="bi bi-file-earmark-pdf text-red"></i> Xuất PDF 
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('tuyen-sinh.pdf', [$tt, '1']) }}">Bảng 1 - Tổng hợp</a></li>
                    <li><a class="dropdown-item" href="{{ route('tuyen-sinh.pdf', [$tt, '2']) }}">Bảng 2 - Chi tiết từng người</a></li>
                    @if ($tt->co_bang_bo_sung)
                        <li><a class="dropdown-item" href="{{ route('tuyen-sinh.pdf', [$tt, '3']) }}">Bảng 3 - Bổ sung</a></li>
                    @endif
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="{{ route('tuyen-sinh.pdf', [$tt, 'tat-ca']) }}">Cả bộ (mỗi bảng một trang)</a></li>
                </ul>
            </div>
            <a href="{{ route('tuyen-sinh.excel', $tt) }}" class="btn btn-default btn-sm"><i class="bi bi-file-earmark-excel text-green"></i> Xuất Excel</a>
            @if ($tt->trang_thai->choPhepXoa())
                <button type="submit" form="form-xoa" class="btn btn-danger btn-sm"
                        data-xac-nhan="Xóa toàn bộ bảng thanh toán này (kể cả danh sách sinh viên)? Thao tác không thể hoàn tác.">
                    <i class="bi bi-trash"></i> Xóa
                </button>
            @endif
        </div>
    </div>
    <div class="card-body">
        <div class="row tom-tat">
            <div class="col-sm-3"><span class="text-muted">Số sinh viên</span><b>{{ $tt->tong_so_sinh_vien }}</b></div>
            <div class="col-sm-3"><span class="text-muted">Tổng học phí học kỳ đầu tiên</span><b>{{ DinhDang::tien($tt->tong_hoc_phi) }}</b></div>
            <div class="col-sm-3"><span class="text-muted">File đã import</span>{{ $tt->ten_file_import }}</div>
            <div class="col-sm-3"><span class="text-muted">Người tạo</span>{{ $tt->nguoiTao?->ho_ten }} — {{ $tt->created_at->format('d/m/Y H:i') }}</div>
        </div>
        <p class="text-muted" style="margin:8px 0 0"><i class="bi bi-info-circle"></i> File PDF/Excel được xuất theo dữ liệu <b>đã lưu</b>. Nhớ bấm Lưu trước khi xuất.</p>
    </div>
</div>

@if ($thieu !== [] && $tt->trang_thai === TrangThaiThanhToan::NhapThongTin)
    <div class="callout callout-warning">
        <h4><i class="bi bi-list-ul"></i> Cần bổ sung trước khi "Hoàn tất và gửi" ({{ count($thieu) }} mục)</h4>
        <ul class="danh-sach-thieu">@foreach ($thieu as $muc)<li>{{ $muc }}</li>@endforeach</ul>
    </div>
@endif

@if ($kq['canh_bao'] !== [])
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle"></i> <b>Cảnh báo số liệu (theo dữ liệu đã lưu):</b>
        <ul>@foreach ($kq['canh_bao'] as $cb)<li>{{ $cb }}</li>@endforeach</ul>
    </div>
@endif

{{-- ============ Form chính: thông tin chung, 3 bảng, người ký ============ --}}
<form id="form-thanh-toan" method="POST" action="{{ route('tuyen-sinh.update', $tt) }}"
      data-tong-hoc-phi="{{ $tt->tong_hoc_phi }}" data-so-sinh-vien="{{ $tt->tong_so_sinh_vien }}" autocomplete="off">
    @csrf
    @method('PUT')
    <fieldset @disabled(! $choSua)>

    @include('tuyen-sinh.partials.thong-tin-chung')

    <div class="card the-tab">
        <ul class="nav nav-tabs">
            <li class="nav-item"><button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#bang-1"><b>Bảng 1</b> - Tổng hợp</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#bang-2"><b>Bảng 2</b> - Chi tiết từng người</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#bang-3"><b>Bảng 3</b> - Bổ sung @if (! $tt->co_bang_bo_sung)<small class="text-muted">(chưa có)</small>@endif</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#nguoi-ky"><i class="bi bi-pen"></i> Người ký</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#danh-sach"><i class="bi bi-people"></i> Danh sách SV ({{ $tt->tong_so_sinh_vien }})</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#nhat-ky"><i class="bi bi-clock-history"></i> Nhật ký</button></li>
        </ul>
        <div class="tab-content card-body">
            <div class="tab-pane fade show active" id="bang-1">@include('tuyen-sinh.partials.bang-1')</div>
            <div class="tab-pane fade" id="bang-2">@include('tuyen-sinh.partials.bang-2')</div>
            <div class="tab-pane fade" id="bang-3">@include('tuyen-sinh.partials.bang-3')</div>
            <div class="tab-pane fade" id="nguoi-ky">@include('tuyen-sinh.partials.nguoi-ky')</div>
            <div class="tab-pane fade" id="danh-sach">@include('tuyen-sinh.partials.danh-sach-sv')</div>
            <div class="tab-pane fade" id="nhat-ky">@include('tuyen-sinh.partials.nhat-ky')</div>
        </div>
    </div>

    </fieldset>

    @if ($choSua)
        <div class="card thanh-luu">
            <div class="card-body">
                <button type="submit" name="hanh_dong" value="luu" class="btn btn-primary"><i class="bi bi-floppy"></i> Lưu</button>

                @if ($tt->trang_thai === TrangThaiThanhToan::NhapThongTin)
                    <button type="submit" name="hanh_dong" value="hoan_tat" class="btn btn-success"
                            data-xac-nhan="Lưu và chuyển sang &quot;Hoàn tất và gửi&quot;? Sau bước này không thể nhập lại danh sách sinh viên, không tạo/xóa được bảng bổ sung.">
                        <i class="bi bi-send"></i> Lưu và Hoàn tất, gửi
                    </button>
                @elseif ($tt->trang_thai === TrangThaiThanhToan::HoanTatGui)
                    <button type="submit" name="hanh_dong" value="da_thanh_toan" class="btn btn-success"
                            data-xac-nhan="Xác nhận ĐÃ HOÀN THÀNH THANH TOÁN? Bảng sẽ bị khóa, không sửa được nữa.">
                        <i class="bi bi-check-circle"></i> Lưu và xác nhận đã hoàn thành thanh toán
                    </button>
                @endif

                <span class="text-muted" style="margin-left:10px">
                    @if ($tt->trang_thai === TrangThaiThanhToan::HoanTatGui)
                        Ở trạng thái này, mỗi lần lưu các bảng phải luôn đủ thông tin.
                    @else
                        Có thể lưu khi chưa nhập xong.
                    @endif
                </span>
            </div>
        </div>
    @else
        <div class="callout callout-success"><i class="bi bi-lock-fill"></i> Đã hoàn thành thanh toán lúc {{ $tt->thanh_toan_luc?->format('d/m/Y H:i') }}. Bảng đã khóa, chỉ xem và xuất file.</div>
    @endif
</form>

{{-- Các form phụ, đặt ngoài form chính (HTML không cho lồng form); nút bấm dùng thuộc tính form="..." --}}
<form id="form-nhap-lai" method="POST" action="{{ route('tuyen-sinh.nhap-lai', $tt) }}" enctype="multipart/form-data">@csrf</form>
<form id="form-xoa" method="POST" action="{{ route('tuyen-sinh.destroy', $tt) }}">@csrf @method('DELETE')</form>

{{-- Mẫu dòng mới cho các bảng (JS thay __i__ bằng chỉ số) --}}
<script type="text/template" id="mau-dong-quan_ly">@include('tuyen-sinh.partials.dong-quan-ly', ['i' => '__i__', 'd' => []])</script>
<script type="text/template" id="mau-dong-tu_van">@include('tuyen-sinh.partials.dong-tu-van', ['i' => '__i__', 'd' => ['dinh_muc' => $tt->dinh_muc_nhan_su]])</script>
<script type="text/template" id="mau-dong-bo_sung">@include('tuyen-sinh.partials.dong-bo-sung', ['i' => '__i__', 'd' => ['dinh_muc' => $tt->dinh_muc_nhan_su, 'noi_dung_cong_viec' => 'Phụ trách tư vấn tuyển sinh', 'thue_tncn' => 0]])</script>
@endsection

@push('scripts')
<script src="{{ asset('js/tuyen-sinh.js') }}"></script>
@endpush
