@extends('layouts.app')
@section('title', $phien->nhanMucDich())
@section('tieu_de_phu', $donVi->ma)
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-body text-center p-5">
                <div class="spinner-border text-primary mb-3" role="status"></div>
                <h2 class="h5 fw-bold">{{ $phien->nhanMucDich() }}</h2>
                <p class="text-body-secondary mb-1">{{ $donVi->ma }} – {{ $donVi->ten }}</p>
                <p class="text-body-secondary small">
                    @if ($phien->tuNgay) Từ {{ \Carbon\Carbon::parse($phien->tuNgay)->format('d/m/Y') }} đến {{ \Carbon\Carbon::parse($phien->denNgay)->format('d/m/Y') }} · {{ count($phan) }} lần gọi API
                    @else {{ \App\Support\KyHoc::nhanNhhk($phien->nhhk) }} @endif
                </p>
                <button class="btn btn-outline-primary btn-sm mt-2" id="nut-bat-dau"><i class="bi bi-play-fill me-1"></i>Bắt đầu lại</button>
            </div>
        </div>
        <form id="form-tinh" method="POST" action="{{ route('tinh.tinh', $phien->ma) }}">@csrf</form>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const chay = () => TienTrinh.chay({
        tieuDe: @json('Đang lấy dữ liệu – '.$donVi->ma),
        url: @json(route('tinh.tai-phan', $phien->ma)),
        duLieu: {},
        phan: @json(collect($phan)->values()->map(fn ($p, $i) => ['nhan' => $p['nhan'], 'thamSo' => ['phan' => $i]])),
        formXong: 'form-tinh'
    });
    document.getElementById('nut-bat-dau').addEventListener('click', chay);
    chay();
});
</script>
@endpush
