@extends('layouts.app')
@section('title', 'Lớp & phân công')
@section('tieu_de', 'Lớp & đơn vị nhận tiền')
@section('duong_dan')
    <li>Danh mục</li>
    <li class="active">Lớp & phân công</li>
@endsection
@php use App\Support\DinhDang; $admin = auth()->user()->laAdmin(); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="ms-auto d-flex flex-wrap gap-2">
        <x-nut-xuat-ds />
        @if ($admin)
            <form method="POST" action="{{ route('danh-muc.lop.dong-bo') }}">@csrf
                <button class="btn btn-sm btn-outline-primary" data-chu-dang-xu-ly="Đang đồng bộ…"><i class="bi bi-arrow-repeat me-1"></i>Đồng bộ lớp từ API</button></form>
        @endif
    </div>
</div>

<div class="alert alert-light border small mb-3">
    <i class="bi bi-lightbulb me-1 text-warning"></i>
    Bảng <b>lớp</b> chỉ lấy từ API (tên lớp, hệ, đơn vị API báo). Còn lớp nào <b>trả tiền về đơn vị nào, bao nhiêu %</b> là do người quyết định ở đây — đồng bộ API không bao giờ tự đổi.
</div>

<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! request('loc') ? 'active' : '' }}" href="{{ route('danh-muc.lop.index') }}">Tất cả lớp</a></li>
    <li class="nav-item"><a class="nav-link {{ request('loc') === 'chua_co' ? 'active' : '' }}" href="{{ route('danh-muc.lop.index', ['loc' => 'chua_co']) }}">Chưa có đơn vị nhận tiền
        <span class="badge {{ $soChuaCo ? 'text-bg-danger' : 'text-bg-light border' }} ms-1">{{ $soChuaCo }}</span></a></li>
    <li class="nav-item"><a class="nav-link {{ request('loc') === 'nhieu_don_vi' ? 'active' : '' }}" href="{{ route('danh-muc.lop.index', ['loc' => 'nhieu_don_vi']) }}">Thuộc nhiều đơn vị</a></li>
</ul>

<div class="card">
    <div class="card-header">
        <form method="GET" class="d-flex flex-wrap gap-2">
            @if (request('loc'))<input type="hidden" name="loc" value="{{ request('loc') }}">@endif
            <input type="search" name="tim" value="{{ request('tim') }}" class="form-control form-control-sm" style="max-width:240px" placeholder="Mã hoặc tên lớp…">
            <select name="ma_dp" class="form-select form-select-sm" style="max-width:170px" onchange="this.form.submit()">
                <option value="">Mọi đơn vị (API)</option>
                @foreach ($cacMaDp as $m)<option value="{{ $m }}" @selected(request('ma_dp') === $m)>{{ $m }}</option>@endforeach
            </select>
            <select name="he" class="form-select form-select-sm" style="max-width:120px" onchange="this.form.submit()">
                <option value="">Mọi hệ</option>
                @foreach (['TX', 'VL'] as $h)<option value="{{ $h }}" @selected(request('he') === $h)>{{ $h }}</option>@endforeach
            </select>
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>

    @if ($admin)
        <form method="POST" action="{{ route('danh-muc.lop.gan') }}" id="form-gan" class="card-body border-bottom bg-primary-subtle py-2 d-none">@csrf
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="small"><b class="so-chon">0</b> lớp đã chọn → gán cho</span>
                <select name="don_vi_id" class="form-select form-select-sm chon-tim" style="min-width:260px;max-width:340px" required>
                    <option value="">— đơn vị nhận tiền —</option>
                    @foreach ($cacDonVi as $dv)<option value="{{ $dv->id }}">{{ $dv->ma }} – {{ $dv->ten }}{{ $dv->con_quyet_toan ? '' : ' (ngừng)' }}</option>@endforeach
                </select>
                <div class="input-group input-group-sm" style="width:120px"><input name="ty_le" class="form-control" placeholder="%" required><span class="input-group-text">%</span></div>
                <input name="ly_do" class="form-control form-control-sm" style="max-width:240px" placeholder="Ghi chú (không bắt buộc)">
                <button class="btn btn-sm btn-primary" data-chu-dang-xu-ly="Đang gán…"><i class="bi bi-check2 me-1"></i>Gán</button>
            </div>
        </form>
    @endif

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="bang-lop">
            <thead><tr>
                @if ($admin)<th style="width:32px"><input type="checkbox" class="form-check-input" id="chon-het"></th>@endif
                <th>Mã lớp</th><th>Tên lớp</th><th>Hệ</th><th class="an-tren-dt">Niên khóa</th><th>ĐV (API)</th><th>Đơn vị nhận tiền</th>
            </tr></thead>
            <tbody>
            @forelse ($lop as $l)
                <tr>
                    @if ($admin)<td><input type="checkbox" class="form-check-input chon-lop" value="{{ $l->ma_lop }}"></td>@endif
                    <td><a href="{{ route('danh-muc.lop.show', $l->ma_lop) }}" class="fw-semibold text-decoration-none">{{ $l->ma_lop }}</a>
                        @if ($l->nguon === 'du_lieu_cu')<span class="badge text-bg-light border ms-1" title="Lớp từ dữ liệu cũ, API chưa trả về">cũ</span>@endif</td>
                    <td class="small">{{ $l->ten_lop }}</td>
                    <td><span class="badge text-bg-light border">{{ $l->ma_he?->value ?? '?' }}</span></td>
                    <td class="an-tren-dt small">{{ $l->nien_khoa }}</td>
                    <td class="small">{{ $l->ma_dp }}</td>
                    <td>
                        @forelse ($l->phanCong as $pc)
                            <span class="badge {{ $pc->ty_le === 0 ? 'text-bg-warning' : 'text-bg-primary-subtle text-primary-emphasis' }} border me-1">{{ $pc->donVi->ma }} · {{ DinhDang::tyLe($pc->ty_le) }}</span>
                        @empty
                            <span class="badge text-bg-danger-subtle text-danger-emphasis border border-danger-subtle">Chưa có</span>
                        @endforelse
                    </td>
                </tr>
            @empty
                <tr><td colspan="7"><x-trong icon="bi-check2-circle" :chu="$chuaCo ? 'Lớp nào cũng đã có đơn vị nhận tiền.' : 'Không có lớp phù hợp.'" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($lop->hasPages())<div class="card-footer">{{ $lop->links() }}</div>@endif
</div>

@if ($admin)
<script>
(function () {
    const f = document.getElementById('form-gan');
    function capNhat() {
        const c = [...document.querySelectorAll('.chon-lop:checked')];
        f.classList.toggle('d-none', c.length === 0); f.querySelector('.so-chon').textContent = c.length;
        f.querySelectorAll('input[name="ma_lop[]"]').forEach(i => i.remove());
        c.forEach(x => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'ma_lop[]'; i.value = x.value; f.appendChild(i); });
    }
    document.querySelectorAll('.chon-lop').forEach(x => x.addEventListener('change', capNhat));
    document.getElementById('chon-het')?.addEventListener('change', e => { document.querySelectorAll('.chon-lop').forEach(x => x.checked = e.target.checked); capNhat(); });
})();
</script>
@endif
@endsection
