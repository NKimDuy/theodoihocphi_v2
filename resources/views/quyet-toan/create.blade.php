@extends('layouts.app')
@section('title', 'Tạo phiếu – '.$loai->nhan())
@section('tieu_de', $loai->nhan())
@section('tieu_de_phu', 'tạo phiếu mới')
@section('duong_dan')
    <li><a href="{{ route('quyet-toan.index', $loai->duongDan()) }}">{{ $loai->nhan() }}</a></li>
    <li class="active">Tạo phiếu</li>
@endsection
@php use App\Support\KyHoc; @endphp
@section('content')
<div class="row justify-content-center">
<div class="col-xl-7 col-lg-9">
<div class="card">
    <div class="card-header"><h3 class="card-title mb-0"><i class="bi bi-plus-circle me-2"></i>Tạo phiếu {{ mb_strtolower($loai->nhan()) }}</h3></div>
    <form method="POST" action="{{ route('quyet-toan.chuan-bi', $loai->duongDan()) }}" class="card-body">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold">Đơn vị</label>
            <select name="don_vi_id" class="form-select chon-tim" required>
                <option value="">— Chọn đơn vị —</option>
                @foreach ($donVi as $dv)
                    <option value="{{ $dv->id }}" @selected(old('don_vi_id', $dangXem['don_vi']?->id) == $dv->id)>{{ $dv->ma }} – {{ $dv->ten }}</option>
                @endforeach
            </select>
            <div class="form-text">Chỉ hiện đơn vị còn quyết toán. Đơn vị đã ngừng vẫn làm được phiếu bổ sung từ phiếu cũ.</div>
        </div>

        @if ($loai === App\Enums\LoaiQuyetToan::HocPhi)
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Hệ</label>
                    <select name="he" class="form-select" required>
                        @foreach (App\Enums\He::heHocPhi() as $he)<option value="{{ $he->value }}" @selected(old('he') === $he->value)>{{ $he->value }} – {{ $he->nhan() }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Năm học</label>
                    <select name="nam_hoc" class="form-select" id="chon-nam-hoc" required>
                        @foreach (KyHoc::danhSachNamHoc() as $nh)<option value="{{ $nh }}" @selected(old('nam_hoc', $namHoc) === $nh)>{{ $nh }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Đợt</label>
                    <select name="dot" class="form-select" id="chon-dot" required>
                        @foreach ([1, 2, 3] as $d)<option value="{{ $d }}" @selected((int) old('dot', $dot) === $d)>Đợt {{ $d }}</option>@endforeach
                    </select>
                </div>
            </div>
            <div class="alert alert-light border mt-3 mb-0 small" id="khoang-ngay"></div>
            <script>
                (function () {
                    const nh = document.getElementById('chon-nam-hoc'), dot = document.getElementById('chon-dot'), o = document.getElementById('khoang-ngay');
                    function hien() {
                        const y = parseInt(nh.value), d = parseInt(dot.value);
                        const kh = {1: ['01/12/' + y, '31/03/' + (y + 1)], 2: ['01/04/' + (y + 1), '31/07/' + (y + 1)], 3: ['01/08/' + (y + 1), '30/11/' + (y + 1)]}[d];
                        o.innerHTML = '<i class="bi bi-calendar-range me-1"></i>Lấy tiền SV đóng từ <b>' + kh[0] + '</b> đến <b>' + kh[1] + '</b>. Hệ thống gọi API từng tháng và hiện tiến độ.';
                    }
                    nh.addEventListener('change', hien); dot.addEventListener('change', hien); hien();
                })();
            </script>
        @else
            <div class="mb-3">
                <label class="form-label fw-semibold">Học kỳ</label>
                <select name="nhhk" class="form-select" required>
                    @foreach (KyHoc::danhSachHocKy() as $ma => $nhan)<option value="{{ $ma }}" @selected(old('nhhk', $dangXem['nhhk']) === (string) $ma)>{{ $nhan }}</option>@endforeach
                </select>
                <div class="form-text">Quyết toán thi theo đơn vị tổ chức thi, hệ TT, mỗi đơn vị một % thi.</div>
            </div>
        @endif

        <div class="d-flex gap-2 mt-4">
            <a href="{{ route('quyet-toan.index', $loai->duongDan()) }}" class="btn btn-light">Hủy</a>
            <button class="btn btn-primary ms-auto" data-chu-dang-xu-ly="Đang kiểm tra…"><i class="bi bi-cloud-download me-1"></i>Lấy dữ liệu và tính</button>
        </div>
        <div class="small text-body-secondary mt-2"><i class="bi bi-info-circle me-1"></i>Bước này chỉ tính và cho xem trước, chưa lưu gì. Bấm "Lưu phiếu" ở màn hình sau mới tạo phiếu.</div>
    </form>
</div>
</div>
</div>
@endsection
