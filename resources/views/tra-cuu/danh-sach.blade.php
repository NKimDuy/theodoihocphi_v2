@extends('layouts.app')
@section('title', $tieuDe)
@section('tieu_de', 'Tra cứu đơn vị')
@section('tieu_de_phu', $tieuDe)
@section('duong_dan')
    <li><a href="{{ route('tra-cuu.index') }}">Tra cứu đơn vị</a></li>
    <li class="active">{{ $tieuDe }}</li>
@endsection
@php use App\Support\DinhDang; use App\Services\TraCuu\TraCuuService; $dem = $sv->countBy('tinh_trang'); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="text-body-secondary">{{ $phu }}</div>
    <div class="ms-auto"><x-nut-xuat :pdf="route('tra-cuu.xuat', ['bang' => $xuat['bang'], 'dinhDang' => 'pdf'] + $xuat)" :excel="route('tra-cuu.xuat', ['bang' => $xuat['bang'], 'dinhDang' => 'excel'] + $xuat)" /></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3" id="loc-tt">
    <button class="btn btn-sm btn-dark" data-tt="">Tất cả <span class="badge text-bg-light">{{ $sv->count() }}</span></button>
    @foreach (['da_dong', 'chua_dong', 'chua_co_hoa_don'] as $tt)
        @php [$nhan, $mau] = TraCuuService::nhanTinhTrang($tt); @endphp
        <button class="btn btn-sm btn-outline-{{ $mau }}" data-tt="{{ $tt }}">{{ $nhan }} <span class="badge text-bg-{{ $mau }}">{{ $dem[$tt] ?? 0 }}</span></button>
    @endforeach
    <input type="search" class="form-control form-control-sm ms-auto" style="max-width:240px" placeholder="Tìm MSSV, tên…" data-loc-bang="#bang-sv">
</div>

<div class="card">
    <div class="table-responsive bang-cuon">
        <table class="table table-hover align-middle mb-0" id="bang-sv">
            <thead><tr><th>#</th><th>MSSV</th><th>Họ tên</th><th class="an-tren-dt">Ngày sinh</th><th class="an-tren-dt">Lớp</th><th class="so">Phải thu</th><th class="so">Đã đóng</th><th>Tình trạng</th></tr></thead>
            <tbody>
            @forelse ($sv as $i => $s)
                @php [$nhan, $mau] = TraCuuService::nhanTinhTrang($s['tinh_trang']); @endphp
                <tr data-tt="{{ $s['tinh_trang'] }}">
                    <td class="text-body-secondary">{{ $i + 1 }}</td>
                    <td><a href="{{ route('sinh-vien.show', $s['ma_sv']) }}" class="fw-semibold text-decoration-none">{{ $s['ma_sv'] }}</a></td>
                    <td>{{ $s['ho_lot'] }} <b>{{ $s['ten'] }}</b></td>
                    <td class="an-tren-dt small">{{ $s['ngay_sinh'] }}</td><td class="an-tren-dt small">{{ $s['ma_lop'] }}</td>
                    <td class="so">{{ $s['phai_thu'] ? DinhDang::tien($s['phai_thu']) : '' }}</td>
                    <td class="so">{{ $s['da_dong'] ? DinhDang::tien($s['da_dong']) : '' }}</td>
                    <td><span class="badge text-bg-{{ $mau }}-subtle text-{{ $mau }}-emphasis border border-{{ $mau }}-subtle">{{ $nhan }}</span>@if ($s['ngay_dong'])<div class="small text-body-secondary">{{ \Carbon\Carbon::parse($s['ngay_dong'])->format('d/m/Y') }}</div>@endif</td>
                </tr>
            @empty
                <tr><td colspan="8"><x-trong icon="bi-people" chu="Không có sinh viên." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<script>
document.querySelectorAll('#loc-tt [data-tt]').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('#loc-tt [data-tt]').forEach(x => x.classList.toggle('active', x === b));
    document.querySelectorAll('#bang-sv tbody tr[data-tt]').forEach(r => r.classList.toggle('d-none', b.dataset.tt !== '' && r.dataset.tt !== b.dataset.tt));
}));
</script>
@endsection
