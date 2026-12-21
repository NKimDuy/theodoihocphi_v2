@extends('layouts.app')
@section('title', 'Đối chiếu tiền đã đóng')
@section('tieu_de_phu', 'tiền sinh viên đã đóng theo khoảng ngày')
@section('duong_dan')
    <li>Tra cứu</li>
    <li class="active">Đối chiếu tiền đã đóng</li>
@endsection
@section('content')
<div class="row justify-content-center">
<div class="col-xl-7 col-lg-9">
<div class="card">
    <div class="card-header"><h3 class="card-title mb-0"><i class="bi bi-clipboard2-check me-2"></i>Đối chiếu tiền sinh viên đã đóng</h3></div>
    <form method="POST" action="{{ route('doi-chieu.chuan-bi') }}" class="card-body">
        @csrf
        <p class="text-body-secondary small">Hệ thống tính <b>giống hệt lúc kế toán tạo phiếu quyết toán học phí</b>, nhưng chỉ để xem, không lưu. Mỗi dòng cho biết đã được quyết toán ở phiếu nào, hay chưa. Khoảng ngày dài được tách ra từng tháng và hiện tiến độ.</p>
        <div class="row g-3">
            <div class="col-md-12">
                <label class="form-label fw-semibold">Đơn vị</label>
                <select name="don_vi_id" class="form-select chon-tim" required @if ($donVi->count() === 1) readonly @endif>
                    @foreach ($donVi as $dv)<option value="{{ $dv->id }}" @selected(old('don_vi_id', $dangXem['don_vi']?->id) == $dv->id)>{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Hệ</label>
                <select name="he" class="form-select">@foreach (App\Enums\He::heHocPhi() as $h)<option value="{{ $h->value }}" @selected(old('he', $he) === $h->value)>{{ $h->value }} – {{ $h->nhan() }}</option>@endforeach</select>
            </div>
            <div class="col-md-4"><label class="form-label fw-semibold">Từ ngày</label><input type="date" name="tu" value="{{ old('tu', $tu) }}" class="form-control" required></div>
            <div class="col-md-4"><label class="form-label fw-semibold">Đến ngày</label><input type="date" name="den" value="{{ old('den', $den) }}" max="{{ now()->toDateString() }}" class="form-control" required></div>
        </div>
        <div class="d-flex mt-4"><button class="btn btn-primary ms-auto" data-chu-dang-xu-ly="Đang chuẩn bị…"><i class="bi bi-search me-1"></i>Đối chiếu</button></div>
    </form>
</div>
</div>
</div>
@endsection
