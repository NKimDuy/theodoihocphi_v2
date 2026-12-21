@extends('layouts.app')
@section('title', 'Yêu cầu danh mục')
@section('tieu_de_phu', 'đề nghị sửa % và thêm lớp')
@section('duong_dan')
    <li>Danh mục</li>
    <li class="active">Yêu cầu danh mục</li>
@endsection
@php use App\Enums\TrangThaiYeuCau; use App\Enums\LoaiYeuCau; use App\Support\DinhDang; $admin = auth()->user()->laAdmin(); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="ms-auto d-flex gap-2">
        <x-nut-xuat-ds />
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#hop-gui-yc"><i class="bi bi-send me-1"></i>Gửi đề nghị</button>
    </div>
</div>
<p class="small text-body-secondary">Kế toán đề nghị sửa % hoặc thêm lớp vào đơn vị; admin duyệt thì hệ thống tự cập nhật đúng số đề nghị (và ghi lịch sử), từ chối thì phải ghi lý do.</p>

<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! $trangThai ? 'active' : '' }}" href="{{ route('yeu-cau.index', ['trang_thai' => '']) }}">Tất cả</a></li>
    @foreach (TrangThaiYeuCau::cases() as $tt)
        <li class="nav-item"><a class="nav-link {{ $trangThai === $tt->value ? 'active' : '' }}" href="{{ route('yeu-cau.index', ['trang_thai' => $tt->value]) }}">{{ $tt->nhan() }} <span class="badge text-bg-{{ $tt->mau() }} ms-1">{{ $dem[$tt->value] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<div class="row g-3">
@forelse ($yeuCau as $y)
    <div class="col-md-6 col-xxl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <div><span class="text-body-secondary small">#{{ $y->id }} · {{ $y->created_at->format('d/m/Y H:i') }}</span><div class="fw-bold">{{ $y->loai->nhan() }}</div></div>
                    <span class="badge text-bg-{{ $y->trang_thai->mau() }}">{{ $y->trang_thai->nhan() }}</span>
                </div>
                <div class="mb-2"><a href="{{ route('danh-muc.don-vi.show', $y->don_vi_id) }}" class="fw-semibold text-decoration-none">{{ $y->donVi->ma }}</a>
                    @if ($y->ma_lop) / <a href="{{ route('danh-muc.lop.show', $y->ma_lop) }}" class="text-decoration-none">{{ $y->ma_lop }}</a>@endif</div>
                <div class="d-flex align-items-center gap-2 fs-5 mb-2">
                    <span class="text-body-secondary">{{ $y->ty_le_hien_tai === null ? '—' : DinhDang::tyLe($y->ty_le_hien_tai) }}</span><i class="bi bi-arrow-right"></i><b class="text-primary">{{ DinhDang::tyLe($y->ty_le_de_nghi) }}</b>
                </div>
                <div class="small mb-2"><span class="text-body-secondary">Lý do:</span> {{ $y->ly_do }}</div>
                <div class="small text-body-secondary">Người gửi: {{ $y->nguoiGui->ho_ten }}@if ($y->quyetToan) · từ phiếu <a href="{{ route('quyet-toan.show', $y->quyet_toan_id) }}">{{ $y->quyetToan->so_phieu }}</a>@endif</div>
                @if ($y->trang_thai !== TrangThaiYeuCau::ChoXuLy)
                    <div class="small mt-2 p-2 rounded bg-body-tertiary">{{ $y->nguoiXuLy?->ho_ten }} · {{ $y->xu_ly_luc?->format('d/m/Y H:i') }}@if ($y->ghi_chu_xu_ly): {{ $y->ghi_chu_xu_ly }}@endif</div>
                @endif
            </div>
            @if ($admin && $y->trang_thai === TrangThaiYeuCau::ChoXuLy)
                <div class="card-footer d-flex gap-2">
                    <form method="POST" action="{{ route('yeu-cau.tu-choi', $y) }}" data-ly-do data-tieu-de="Từ chối đề nghị" data-chu-nut="Từ chối" data-mau-nut="btn-danger" data-xac-nhan="Từ chối đề nghị #{{ $y->id }}? Người gửi sẽ nhận được lý do.">@csrf
                        <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Từ chối</button></form>
                    <form method="POST" action="{{ route('yeu-cau.duyet', $y) }}" class="ms-auto" data-tieu-de="Duyệt đề nghị" data-chu-nut="Duyệt" data-mau-nut="btn-success" data-xac-nhan="Hệ thống sẽ cập nhật <b>{{ $y->ma_lop ?? '% thi '.$y->donVi->ma }}</b> ({{ $y->donVi->ma }}) thành <b>{{ DinhDang::tyLe($y->ty_le_de_nghi) }}</b>.">@csrf
                        <button class="btn btn-sm btn-success"><i class="bi bi-check2 me-1"></i>Duyệt</button></form>
                </div>
            @endif
        </div>
    </div>
@empty
    <div class="col-12"><div class="card"><x-trong icon="bi-inbox" chu="Không có đề nghị nào." /></div></div>
@endforelse
</div>
@if ($yeuCau->hasPages())<div class="mt-3">{{ $yeuCau->links() }}</div>@endif

<div class="modal fade" id="hop-gui-yc" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST" action="{{ route('yeu-cau.store') }}">@csrf
            <div class="modal-header"><h5 class="modal-title">Gửi đề nghị</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label fw-semibold">Loại</label>
                    <select name="loai" class="form-select" id="yc-loai">@foreach (LoaiYeuCau::cases() as $l)<option value="{{ $l->value }}">{{ $l->nhan() }}</option>@endforeach</select></div>
                <div class="mb-3"><label class="form-label fw-semibold">Đơn vị</label>
                    <select name="don_vi_id" class="form-select chon-tim" required><option value="">— chọn —</option>@foreach ($cacDonVi as $dv)<option value="{{ $dv->id }}">{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach</select></div>
                <div class="mb-3" id="yc-o-lop"><label class="form-label fw-semibold">Mã lớp</label><input name="ma_lop" class="form-control text-uppercase"></div>
                <div class="mb-3"><label class="form-label fw-semibold">% đề nghị</label><input name="ty_le_de_nghi" class="form-control" required placeholder="vd 17 hoặc 17,5"></div>
                <div><label class="form-label fw-semibold">Lý do</label><textarea name="ly_do" class="form-control" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button class="btn btn-primary"><i class="bi bi-send me-1"></i>Gửi</button></div>
        </form>
    </div>
</div>
<script>
(function () { const l = document.getElementById('yc-loai'), o = document.getElementById('yc-o-lop');
  const f = () => { const thi = l.value === 'sua_ty_le_thi'; o.classList.toggle('d-none', thi); o.querySelector('input').required = !thi; }; l.addEventListener('change', f); f(); })();
</script>
@endsection
