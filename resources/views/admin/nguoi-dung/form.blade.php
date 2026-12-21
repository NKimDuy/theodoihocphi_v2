@extends('layouts.app')
@section('title', $nd->exists ? $nd->ho_ten : 'Thêm người dùng')
@section('tieu_de', 'Người dùng')
@section('tieu_de_phu', $nd->exists ? $nd->ho_ten : 'thêm mới')
@section('duong_dan')
    <li>Quản trị</li>
    <li><a href="{{ route('admin.nguoi-dung.index') }}">Người dùng</a></li>
    <li class="active">{{ $nd->exists ? $nd->email : 'Thêm mới' }}</li>
@endsection
@php use App\Enums\VaiTro; use App\Enums\ChucDanh; use App\Enums\QuyenThem;
    $vt = old('vai_tro', $nd->vai_tro?->value); $dvChon = collect(old('don_vi_id', $nd->exists ? $nd->donVi->pluck('id')->all() : []))->map(fn ($x) => (int) $x);
    $qChon = old('quyen', $nd->exists ? $nd->quyenThem->pluck('quyen')->all() : []); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    @if ($nd->exists)
        @unless ($nd->hoat_dong)<span class="badge text-bg-danger">Đang khóa</span>@endunless
        <div class="ms-auto d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.nguoi-dung.dat-lai', $nd) }}" data-tieu-de="Gửi link đặt mật khẩu" data-xac-nhan="Gửi link đặt mật khẩu mới (hạn 60 phút) tới <b>{{ $nd->email }}</b>?">@csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-key me-1"></i>Gửi link đặt mật khẩu</button></form>
            @if (! $nd->laAdmin() && $nd->hoat_dong)
                <form method="POST" action="{{ route('admin.nguoi-dung.dang-nhap-thay', $nd) }}" data-tieu-de="Đăng nhập thay" data-xac-nhan="Vào hệ thống với tư cách <b>{{ $nd->ho_ten }}</b>? Mọi thao tác sẽ ghi tên người này, và nhật ký ghi lại việc admin đăng nhập thay.">@csrf<button class="btn btn-sm btn-outline-warning"><i class="bi bi-person-badge me-1"></i>Đăng nhập thay</button></form>
            @endif
            @unless ($nd->is(auth()->user()))
                <form method="POST" action="{{ route('admin.nguoi-dung.khoa', $nd) }}" @if ($nd->hoat_dong) data-ly-do data-mau-nut="btn-danger" @endif data-tieu-de="{{ $nd->hoat_dong ? 'Khóa tài khoản' : 'Mở khóa' }}" data-xac-nhan="{{ $nd->hoat_dong ? 'Khóa tài khoản này? Người dùng bị đăng xuất ngay và không đăng nhập được nữa.' : 'Mở khóa tài khoản này?' }}">@csrf
                    <button class="btn btn-sm {{ $nd->hoat_dong ? 'btn-outline-danger' : 'btn-success' }}"><i class="bi {{ $nd->hoat_dong ? 'bi-lock' : 'bi-unlock' }} me-1"></i>{{ $nd->hoat_dong ? 'Khóa' : 'Mở khóa' }}</button></form>
            @endunless
        </div>
    @endif
</div>

<div class="row g-3">
    <div class="col-xl-7">
        <form class="card" method="POST" action="{{ $nd->exists ? route('admin.nguoi-dung.update', $nd) : route('admin.nguoi-dung.store') }}">@csrf @if ($nd->exists) @method('PUT') @endif
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label fw-semibold">Họ tên</label><input name="ho_ten" class="form-control @error('ho_ten') is-invalid @enderror" value="{{ old('ho_ten', $nd->ho_ten) }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Email đăng nhập</label><input name="email" type="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $nd->email) }}" required></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Điện thoại</label><input name="dien_thoai" class="form-control" value="{{ old('dien_thoai', $nd->dien_thoai) }}"></div>
                    <div class="col-md-6"><label class="form-label fw-semibold">Vai trò</label>
                        <select name="vai_tro" class="form-select" id="chon-vai-tro">@foreach (VaiTro::cases() as $v)<option value="{{ $v->value }}" @selected($vt === $v->value)>{{ $v->nhan() }}</option>@endforeach</select></div>
                    <div class="col-12 chi-dvlk">
                        <div class="row g-3">
                            <div class="col-md-5"><label class="form-label fw-semibold">Chức danh tại ĐVLK</label>
                                <select name="chuc_danh" class="form-select @error('chuc_danh') is-invalid @enderror"><option value="">— chọn —</option>@foreach (ChucDanh::cases() as $c)<option value="{{ $c->value }}" @selected(old('chuc_danh', $nd->chuc_danh?->value) === $c->value)>{{ $c->nhan() }}</option>@endforeach</select>
                                <div class="form-text">Lãnh đạo, kế toán ĐVLK nhận email khi có phiếu gửi tới.</div></div>
                            <div class="col-md-7"><label class="form-label fw-semibold">Đơn vị phụ trách</label>
                                <select name="don_vi_id[]" class="form-select chon-tim @error('don_vi_id') is-invalid @enderror" multiple>@foreach ($cacDonVi as $dv)<option value="{{ $dv->id }}" @selected($dvChon->contains($dv->id))>{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach</select></div>
                        </div>
                    </div>
                    <div class="col-12 khong-admin">
                        <label class="form-label fw-semibold d-block">Quyền thêm</label>
                        @foreach (QuyenThem::cases() as $q)
                            <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="quyen[]" value="{{ $q->value }}" id="q-{{ $q->value }}" @checked(in_array($q->value, $qChon, true))><label class="form-check-label" for="q-{{ $q->value }}">{{ $q->nhan() }}</label></div>
                        @endforeach
                    </div>
                    @unless ($nd->exists)
                        <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="gui_link" value="1" id="gui-link" checked><label class="form-check-label" for="gui-link">Gửi email link đặt mật khẩu cho người dùng ngay</label></div></div>
                    @endunless
                </div>
            </div>
            <div class="card-footer d-flex"><button class="btn btn-primary ms-auto"><i class="bi bi-save me-1"></i>{{ $nd->exists ? 'Lưu' : 'Tạo tài khoản' }}</button></div>
        </form>
    </div>
    @if ($nd->exists)
        <div class="col-xl-5">
            <div class="card mb-3">
                <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-clock-history me-1"></i>Lịch sử tài khoản</h2></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($lichSu as $ls)
                        <li class="list-group-item"><div class="d-flex justify-content-between"><b>{{ str_replace('_', ' ', $ls->hanh_dong) }}</b><span class="text-body-secondary">{{ $ls->created_at->format('d/m/Y H:i') }}</span></div>
                            <div class="text-body-secondary">bởi {{ $ls->nguoiThucHien?->ho_ten ?? 'hệ thống' }}</div>
                            @if ($ls->du_lieu)<div class="font-monospace text-break" style="font-size:.75rem">@foreach (($ls->du_lieu['moi'] ?? $ls->du_lieu) as $k => $v){{ $k }}: {{ is_array($ls->du_lieu['cu'] ?? null) && array_key_exists($k, $ls->du_lieu['cu']) ? $ls->du_lieu['cu'][$k].' → ' : '' }}{{ is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v }}<br>@endforeach</div>@endif</li>
                    @empty
                        <li class="list-group-item text-body-secondary">Chưa có.</li>
                    @endforelse
                </ul>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-box-arrow-in-right me-1"></i>10 lần đăng nhập gần nhất</h2></div>
                <ul class="list-group list-group-flush small">
                    @forelse ($dangNhap as $dn)
                        <li class="list-group-item d-flex justify-content-between"><span><i class="bi {{ $dn->thanh_cong ? 'bi-check-circle text-success' : 'bi-x-circle text-danger' }} me-1"></i>{{ $dn->created_at->format('d/m/Y H:i') }}</span><span class="text-body-secondary">{{ $dn->ip }}</span></li>
                    @empty
                        <li class="list-group-item text-body-secondary">Chưa đăng nhập lần nào.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    @endif
</div>
<script>
(function () { const s = document.getElementById('chon-vai-tro');
  const f = () => { document.querySelectorAll('.chi-dvlk').forEach(e => e.classList.toggle('d-none', s.value !== 'dvlk')); document.querySelectorAll('.khong-admin').forEach(e => e.classList.toggle('d-none', s.value === 'admin')); };
  s.addEventListener('change', f); f(); })();
</script>
@endsection
