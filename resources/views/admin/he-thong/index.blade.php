@extends('layouts.app')
@section('title', 'Hệ thống')
@section('tieu_de_phu', 'cấu hình và vận hành')
@section('duong_dan')
    <li>Quản trị</li>
    <li class="active">Hệ thống</li>
@endsection
@section('content')
<div class="row g-3">
    <div class="col-xl-7">
        <form class="card" method="POST" action="{{ route('admin.he-thong.cau-hinh') }}">@csrf @method('PUT')
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-pen me-1"></i>Người ký trên mẫu in & email thông báo</h2></div>
            <div class="card-body">
                <p class="small text-body-secondary">Khi phiếu Hoàn tất, hệ thống chép người ký lúc đó vào phiếu — đổi ở đây không làm thay đổi phiếu đã hoàn tất.</p>
                <div class="row g-3">
                    @foreach ($cauHinh as $ten => $c)
                        <div class="{{ str_contains($ten, '_cv_') ? 'col-md-5' : (str_contains($ten, '_ten_') ? 'col-md-7' : 'col-12') }}">
                            <label class="form-label small fw-semibold">{{ $c['nhan'] }}</label>
                            @if (str_contains($ten, '_cv_'))
                                <textarea name="{{ $ten }}" rows="2" class="form-control form-control-sm @error($ten) is-invalid @enderror">{{ old($ten, $c['gia_tri']) }}</textarea>
                            @else
                                <input name="{{ $ten }}" class="form-control form-control-sm @error($ten) is-invalid @enderror" value="{{ old($ten, $c['gia_tri']) }}">
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="card-footer d-flex"><button class="btn btn-primary ms-auto"><i class="bi bi-save me-1"></i>Lưu cấu hình</button></div>
        </form>
    </div>
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-tools me-1"></i>Vận hành</h2></div>
            <div class="card-body d-grid gap-2">
                <form method="POST" action="{{ route('admin.he-thong.bao-tri') }}" data-tieu-de="{{ $baoTri ? 'Tắt bảo trì' : 'Bật bảo trì' }}" data-mau-nut="{{ $baoTri ? 'btn-success' : 'btn-warning' }}"
                      data-xac-nhan="{{ $baoTri ? 'Mở lại hệ thống cho mọi người?' : 'Người dùng khác sẽ thấy trang &quot;Đang bảo trì&quot; cho tới khi tắt. Trình duyệt này vẫn vào được.' }}">@csrf
                    <button class="btn w-100 {{ $baoTri ? 'btn-success' : 'btn-outline-warning' }}"><i class="bi {{ $baoTri ? 'bi-play-circle' : 'bi-cone-striped' }} me-1"></i>{{ $baoTri ? 'Đang bảo trì — bấm để tắt' : 'Bật chế độ bảo trì' }}</button></form>
                <form method="POST" action="{{ route('admin.he-thong.xoa-cache') }}" data-tieu-de="Xóa cache" data-xac-nhan="Xóa dữ liệu API lưu tạm và cache giao diện. Ai đang ở màn hình xem trước phiếu sẽ phải bấm tính lại.">@csrf
                    <button class="btn btn-outline-secondary w-100"><i class="bi bi-eraser me-1"></i>Xóa cache</button></form>
                <a href="{{ route('admin.api.index') }}" class="btn btn-outline-primary"><i class="bi bi-plug me-1"></i>Kiểm tra API</a>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-speedometer2 me-1"></i>Số liệu nhanh</h2></div>
            <ul class="list-group list-group-flush small">@foreach ($so as $k => $v)<li class="list-group-item d-flex justify-content-between"><span>{{ $k }}</span><b class="{{ $k === 'Lỗi API 24 giờ' && $v ? 'text-danger' : '' }}">{{ $v }}</b></li>@endforeach</ul>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-hdd-rack me-1"></i>Máy chủ</h2></div>
            <ul class="list-group list-group-flush small">@foreach ($thongTin as $k => $v)<li class="list-group-item d-flex justify-content-between gap-2"><span>{{ $k }}</span><span class="text-end text-break {{ in_array($v, ['THIẾU', 'thiếu'], true) ? 'text-danger fw-bold' : '' }}">{{ $v }}</span></li>@endforeach</ul>
        </div>
    </div>
</div>
@endsection
