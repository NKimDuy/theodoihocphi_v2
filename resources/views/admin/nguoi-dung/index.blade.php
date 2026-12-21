@extends('layouts.app')
@section('title', 'Người dùng')
@section('tieu_de_phu', 'tài khoản và phân quyền')
@section('duong_dan')
    <li>Quản trị</li>
    <li class="active">Người dùng</li>
@endsection
@php use App\Enums\VaiTro; use App\Enums\QuyenThem; @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="ms-auto d-flex gap-2"><x-nut-xuat-ds /><a href="{{ route('admin.nguoi-dung.create') }}" class="btn btn-sm btn-primary"><i class="bi bi-person-plus me-1"></i>Thêm người dùng</a></div>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! request('vai_tro') ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['vai_tro' => null, 'page' => null]) }}">Tất cả <span class="badge text-bg-light border">{{ $dem->sum() }}</span></a></li>
    @foreach (VaiTro::cases() as $vt)
        <li class="nav-item"><a class="nav-link {{ request('vai_tro') === $vt->value ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['vai_tro' => $vt->value, 'page' => null]) }}">{{ $vt->nhan() }} <span class="badge text-bg-light border">{{ $dem[$vt->value] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<div class="card">
    <div class="card-header">
        <form method="GET" class="d-flex flex-wrap gap-2">
            @if (request('vai_tro'))<input type="hidden" name="vai_tro" value="{{ request('vai_tro') }}">@endif
            <input type="search" name="tim" value="{{ request('tim') }}" class="form-control form-control-sm" style="max-width:240px" placeholder="Tên hoặc email…">
            <select name="don_vi_id" class="form-select form-select-sm chon-tim" style="min-width:200px;max-width:260px" onchange="this.form.submit()">
                <option value="">Mọi đơn vị</option>
                @foreach ($cacDonVi as $dv)<option value="{{ $dv->id }}" @selected((string) request('don_vi_id') === (string) $dv->id)>{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach
            </select>
            <select name="trang_thai" class="form-select form-select-sm" style="max-width:200px" onchange="this.form.submit()">
                <option value="">Mọi trạng thái</option>
                <option value="khoa" @selected(request('trang_thai') === 'khoa')>Đang khóa</option>
                <option value="chua_dang_nhap" @selected(request('trang_thai') === 'chua_dang_nhap')>Chưa đăng nhập lần nào</option>
            </select>
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <form method="POST" action="{{ route('admin.nguoi-dung.quyen-hang-loat') }}" id="form-hang-loat" class="card-body border-bottom bg-primary-subtle py-2 d-none">@csrf
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="small"><b class="so-chon">0</b> người đã chọn:</span>
            <select name="cach" class="form-select form-select-sm" style="width:auto"><option value="cap">Cấp quyền</option><option value="thu">Thu quyền</option></select>
            <select name="quyen" class="form-select form-select-sm" style="width:auto">@foreach (QuyenThem::cases() as $q)<option value="{{ $q->value }}">{{ $q->nhan() }}</option>@endforeach</select>
            <button class="btn btn-sm btn-primary">Áp dụng</button>
        </div>
    </form>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th style="width:32px"><input type="checkbox" class="form-check-input" id="chon-het"></th><th>Họ tên</th><th>Vai trò</th><th>Đơn vị</th><th class="an-tren-dt">Quyền thêm</th><th class="an-tren-dt">Đăng nhập</th><th></th></tr></thead>
            <tbody>
            @forelse ($nguoiDung as $u)
                <tr class="{{ $u->hoat_dong ? '' : 'opacity-50' }}">
                    <td><input type="checkbox" class="form-check-input chon-nd" value="{{ $u->id }}"></td>
                    <td><a href="{{ route('admin.nguoi-dung.edit', $u) }}" class="fw-semibold text-decoration-none">{{ $u->ho_ten }}</a>
                        @unless ($u->hoat_dong)<span class="badge text-bg-danger ms-1">Khóa</span>@endunless
                        <div class="small text-body-secondary">{{ $u->email }}</div></td>
                    <td><span class="badge text-bg-{{ $u->laAdmin() ? 'dark' : ($u->laKeToan() ? 'primary' : 'info') }}">{{ $u->vai_tro->nhan() }}</span>
                        @if ($u->chuc_danh)<div class="small text-body-secondary">{{ $u->chuc_danh->nhan() }}</div>@endif</td>
                    <td class="small">{{ $u->donVi->pluck('ma')->join(', ') ?: '—' }}</td>
                    <td class="an-tren-dt">@foreach ($u->quyenThem as $q)<span class="badge text-bg-light border me-1">{{ QuyenThem::from($q->quyen)->nhan() }}</span>@endforeach</td>
                    <td class="an-tren-dt small text-body-secondary">{{ $u->dang_nhap_luc?->diffForHumans() ?? 'chưa' }}</td>
                    <td class="text-end"><a href="{{ route('admin.nguoi-dung.edit', $u) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a></td>
                </tr>
            @empty
                <tr><td colspan="7"><x-trong icon="bi-people" chu="Không có người dùng phù hợp." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($nguoiDung->hasPages())<div class="card-footer">{{ $nguoiDung->links() }}</div>@endif
</div>
<script>
(function () {
    const f = document.getElementById('form-hang-loat');
    function cn() { const c = [...document.querySelectorAll('.chon-nd:checked')]; f.classList.toggle('d-none', !c.length); f.querySelector('.so-chon').textContent = c.length;
        f.querySelectorAll('input[name="user_id[]"]').forEach(i => i.remove());
        c.forEach(x => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'user_id[]'; i.value = x.value; f.appendChild(i); }); }
    document.querySelectorAll('.chon-nd').forEach(x => x.addEventListener('change', cn));
    document.getElementById('chon-het').addEventListener('change', e => { document.querySelectorAll('.chon-nd').forEach(x => x.checked = e.target.checked); cn(); });
})();
</script>
@endsection
