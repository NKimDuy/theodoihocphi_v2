@extends('layouts.app')
@section('title', 'SV '.$mssv)
@section('tieu_de', 'Sinh viên')
@section('tieu_de_phu', $mssv)
@section('duong_dan')
    <li><a href="{{ route('sinh-vien.tim') }}">Sinh viên</a></li>
    <li class="active">{{ $mssv }}</li>
@endsection
@php use App\Support\DinhDang; use App\Support\KyHoc; @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('sinh-vien.tim') }}" class="btn btn-sm btn-light"><i class="bi bi-arrow-left"></i></a>
    <form method="GET" action="{{ route('sinh-vien.tim') }}" class="input-group input-group-sm ms-auto" style="max-width:280px">
        <input name="mssv" class="form-control text-uppercase" placeholder="MSSV khác…" required><button class="btn btn-outline-primary"><i class="bi bi-search"></i></button>
    </form>
</div>

@isset($loiApi)
    <div class="alert alert-danger">Không lấy được dữ liệu từ API: {{ $loiApi }}</div>
@else
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <div class="avatar-chu">{{ mb_substr($sv['TenSV'] ?? '?', 0, 1) }}</div>
        <div class="flex-grow-1">
            <div class="h4 fw-bold mb-0">{{ $sv['HoLotSV'] ?? '' }} {{ $sv['TenSV'] ?? '' }}</div>
            <div class="text-body-secondary">{{ $mssv }} · {{ $sv['NgaySinhC'] ?? '' }} · {{ $sv['PHAI'] ?? '' }}</div>
            <div class="small">Lớp <b>{{ $sv['MaLop'] ?? '' }}</b> {{ $sv['TenLop'] ?? '' }} · {{ $sv['TenHe'] ?? '' }}</div>
        </div>
        <x-nut-xuat :pdf="route('sinh-vien.xuat', [$mssv, 'pdf'])" :excel="route('sinh-vien.xuat', [$mssv, 'excel'])" />
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-receipt me-1"></i>Hóa đơn học phí <span class="badge text-bg-light border">{{ count($hoaDon) }}</span></h2></div>
            <div class="card-body p-0">
                @forelse ($hoaDon as $hd)
                    <div class="p-3 border-bottom">
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <b>{{ KyHoc::nhanNhhk($hd['nhhk']) }}</b><span class="text-body-secondary small">GBHP {{ $hd['so_gbhp'] }}</span>
                            <span class="ms-auto fw-bold">{{ DinhDang::tien($hd['tong']) }} đ</span>
                            @if ($hd['da_dong'])<span class="badge text-bg-success">Đã đóng {{ \Carbon\Carbon::parse($hd['ngay_dong'])->format('d/m/Y') }}</span>
                            @else<span class="badge text-bg-warning">Chưa đóng</span>@endif
                        </div>
                        <div class="table-responsive"><table class="table table-sm mb-0 small">
                            @foreach ($hd['mon'] as $m)<tr><td style="width:110px">{{ $m['ma_mh'] }}</td><td>{{ $m['ten_mh'] }}</td><td class="text-body-secondary">{{ $m['nhom'] }}</td><td class="so">{{ DinhDang::tien($m['phai_thu']) }}</td></tr>@endforeach
                        </table></div>
                    </div>
                @empty
                    <x-trong icon="bi-receipt" chu="Chưa có hóa đơn." />
                @endforelse
            </div>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center gap-2"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-journal-check me-1"></i>Môn đăng ký</h2>
                <form method="GET" class="ms-auto"><select name="nhhk" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach (KyHoc::danhSachHocKy() as $ma => $nhan)<option value="{{ $ma }}" @selected($nhhk === (string) $ma)>{{ $nhan }}</option>@endforeach
                </select></form></div>
            <ul class="list-group list-group-flush small">
                @forelse ($monDk as $m)
                    <li class="list-group-item d-flex justify-content-between"><span><b>{{ $m['MaMH'] ?? '' }}</b> {{ $m['TenMH'] ?? '' }}</span><span class="text-body-secondary text-nowrap">{{ $m['NhomTo'] ?? '' }} · {{ (float) ($m['SoTinChi'] ?? 0) }} TC</span></li>
                @empty
                    <li class="list-group-item text-body-secondary">Không đăng ký môn nào trong học kỳ này.</li>
                @endforelse
            </ul>
        </div>
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-file-earmark-check me-1"></i>Đã vào phiếu quyết toán</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($daQuyetToan as $dong)
                    @php $p = $dong->first()->quyetToan; @endphp
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center"><a href="{{ route('quyet-toan.show', $p) }}" class="fw-semibold text-decoration-none">{{ $p->so_phieu }}</a><x-trang-thai :tt="$p->trang_thai" /></div>
                        <div class="text-body-secondary">{{ $dong->pluck('ma_mh')->join(', ') }} · {{ DinhDang::tien($dong->sum('phai_thu')) }} đ</div>
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">Chưa có dòng nào của SV trong phiếu (hệ thống mới).</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endisset
@endsection
