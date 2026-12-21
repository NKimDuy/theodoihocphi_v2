@extends('layouts.app')
@section('title', 'Tra cứu đơn vị')
@section('tieu_de_phu', 'lớp, môn đăng ký, doanh thu')
@section('duong_dan')
    <li>Tra cứu</li>
    <li class="active">Tra cứu đơn vị</li>
@endsection
@php use App\Support\DinhDang; use App\Support\KyHoc; @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div>
        @if ($donVi)<div class="text-body-secondary small">{{ $donVi->ma }} – {{ $donVi->ten }} · {{ KyHoc::nhanNhhk($nhhk) }}</div>@endif
    </div>
    <div class="ms-auto d-flex flex-wrap gap-2 align-items-center">
        @include('tra-cuu.chon-nhanh')
        @if ($donVi)<a href="{{ route('tra-cuu.index', ['lam_moi' => 1]) }}" class="btn btn-sm btn-outline-secondary" title="Lấy lại dữ liệu mới nhất từ API"><i class="bi bi-arrow-clockwise"></i></a>@endif
    </div>
</div>

@if (! $donVi)
    <div class="card"><x-trong icon="bi-building" chu="Chọn một đơn vị ở trên để xem lớp, môn đăng ký và tiền học phí của học kỳ." /></div>
@elseif (isset($loiApi))
    <div class="alert alert-danger"><i class="bi bi-wifi-off me-1"></i>Không lấy được dữ liệu từ API: {{ $loiApi }} <a href="{{ route('tra-cuu.index', ['lam_moi' => 1]) }}" class="alert-link ms-2">Thử lại</a></div>
@else
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3"><x-the-so icon="bi-people" mau="info" nhan="Sinh viên có hóa đơn" :so="number_format($tong['so_sv'], 0, ',', '.')" /></div>
        <div class="col-6 col-lg-3"><x-the-so icon="bi-journal-text" mau="secondary" nhan="Nhóm môn mở" :so="$tong['so_mon']" /></div>
        <div class="col-6 col-lg-3"><x-the-so icon="bi-receipt" mau="warning" nhan="Phải thu" :so="DinhDang::tien($tong['phai_thu'])" /></div>
        <div class="col-6 col-lg-3"><x-the-so icon="bi-cash-coin" mau="success" nhan="SV đã đóng" :so="DinhDang::tien($tong['da_dong'])"
            :phu="$tong['phai_thu'] ? round($tong['da_dong'] * 100 / $tong['phai_thu']).'% số phải thu' : null" /></div>
    </div>

    <div class="card">
        <div class="card-header p-0 border-bottom-0">
            <ul class="nav nav-tabs px-3 pt-2" role="tablist">
                <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-lop"><i class="bi bi-people me-1"></i>Lớp & sinh viên <span class="badge text-bg-light border">{{ $lop->count() }}</span></button></li>
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-mon"><i class="bi bi-journal-check me-1"></i>Đăng ký môn học <span class="badge text-bg-light border">{{ $mon->count() }}</span></button></li>
                @if ($coDoanhThu)<li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-dt"><i class="bi bi-graph-up-arrow me-1"></i>Doanh thu</button></li>@endif
            </ul>
        </div>
        <div class="tab-content">
            <div class="tab-pane fade show active" id="tab-lop">
                <div class="d-flex flex-wrap gap-2 p-2 border-bottom">
                    <input type="search" class="form-control form-control-sm" style="max-width:260px" placeholder="Lọc lớp…" data-loc-bang="#bang-lop">
                    <span class="small text-body-secondary align-self-center">Bấm vào lớp để xem danh sách SV và ai đã đóng tiền.</span>
                    <span class="ms-auto"><x-nut-xuat :pdf="route('tra-cuu.xuat', ['lop', 'pdf'])" :excel="route('tra-cuu.xuat', ['lop', 'excel'])" /></span>
                </div>
                <div class="table-responsive bang-cuon">
                    <table class="table table-hover align-middle mb-0" id="bang-lop">
                        <thead><tr><th>Mã lớp</th><th>Tên lớp</th><th class="so">Số SV</th><th class="so">Đã đóng</th><th class="so an-tren-dt">Phải thu</th><th class="so">Đã thu</th><th style="width:140px">Tỉ lệ đóng</th></tr></thead>
                        <tbody>
                        @forelse ($lop as $l)
                            @php $pt = $l['so_sv'] ? round($l['so_sv_da_dong'] * 100 / $l['so_sv']) : 0; @endphp
                            <tr style="cursor:pointer" onclick="location.href='{{ route('tra-cuu.lop', $l['ma_lop']) }}'">
                                <td><a href="{{ route('tra-cuu.lop', $l['ma_lop']) }}" class="fw-semibold text-decoration-none">{{ $l['ma_lop'] }}</a>
                                    @unless ($l['trong_ds'])<span class="badge text-bg-light border" title="Lớp không có trong danh sách nhận tiền của đơn vị">ngoài DS</span>@endunless</td>
                                <td class="small">{{ $l['ten_lop'] }}</td>
                                <td class="so">{{ $l['so_sv'] }}</td><td class="so">{{ $l['so_sv_da_dong'] }}</td>
                                <td class="so an-tren-dt">{{ DinhDang::tien($l['phai_thu']) }}</td><td class="so fw-semibold">{{ DinhDang::tien($l['da_dong']) }}</td>
                                <td>@if ($l['so_sv'])<div class="progress" style="height:8px" title="{{ $pt }}%"><div class="progress-bar bg-success" style="width:{{ $pt }}%"></div></div>@else<span class="small text-body-secondary">chưa có SV</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-trong icon="bi-people" chu="Học kỳ này đơn vị chưa có lớp nào có hóa đơn." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="tab-pane fade" id="tab-mon">
                <div class="d-flex flex-wrap gap-2 p-2 border-bottom">
                    <input type="search" class="form-control form-control-sm" style="max-width:260px" placeholder="Lọc môn, nhóm…" data-loc-bang="#bang-mon">
                    <span class="ms-auto"><x-nut-xuat :pdf="route('tra-cuu.xuat', ['mon', 'pdf'])" :excel="route('tra-cuu.xuat', ['mon', 'excel'])" /></span>
                </div>
                <div class="table-responsive bang-cuon">
                    <table class="table table-hover align-middle mb-0" id="bang-mon">
                        <thead><tr><th>Môn</th><th>Nhóm</th><th class="an-tren-dt">Lớp</th><th class="an-tren-dt">Lịch học</th><th>Ngày thi</th><th class="so">Sĩ số</th><th class="so">Đã đóng</th></tr></thead>
                        <tbody>
                        @forelse ($mon as $m)
                            @php $url = route('tra-cuu.mon', ['ma_mh' => $m['ma_mh'], 'nhom_to' => $m['nhom_to']]); @endphp
                            <tr style="cursor:pointer" onclick="location.href='{{ $url }}'">
                                <td><a href="{{ $url }}" class="fw-semibold text-decoration-none">{{ $m['ma_mh'] }}</a> <span class="small">{{ $m['ten_mh'] }}</span></td>
                                <td>{{ $m['nhom_to'] }}</td><td class="an-tren-dt small">{{ $m['ma_lop'] }}</td>
                                <td class="an-tren-dt small">{{ $m['lich'] }}<div class="text-body-secondary">{{ $m['tu'] }} – {{ $m['den'] }}</div></td>
                                <td class="small">{{ $m['ngay_thi'] ?? '—' }}</td>
                                <td class="so">{{ $m['si_so'] }}</td>
                                <td class="so"><span class="{{ $m['da_dong'] < $m['co_hoa_don'] ? 'text-warning-emphasis fw-semibold' : '' }}">{{ $m['da_dong'] }}/{{ $m['co_hoa_don'] }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="7"><x-trong icon="bi-journal" chu="Không có thời khóa biểu." /></td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if ($coDoanhThu)
                <div class="tab-pane fade" id="tab-dt">
                    <div class="d-flex flex-wrap gap-2 p-2 border-bottom align-items-center">
                        <span class="small text-body-secondary">Theo lớp tổ chức môn (lớp được nhận tiền). "Dự kiến chi" chỉ để tham khảo — số chính thức nằm trong phiếu quyết toán.</span>
                        <span class="ms-auto"><x-nut-xuat :pdf="route('tra-cuu.xuat', ['doanh-thu', 'pdf'])" :excel="route('tra-cuu.xuat', ['doanh-thu', 'excel'])" /></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Mã lớp</th><th>Tên lớp</th><th class="so">Số SV</th><th class="so">Đã thu</th><th class="so">Chưa thu</th><th class="so">%</th><th class="so">Dự kiến chi</th></tr></thead>
                            <tbody>
                            @foreach ($doanhThu as $d)
                                <tr class="{{ $d['ty_le'] === null ? 'table-light text-body-secondary' : '' }}">
                                    <td class="fw-semibold">{{ $d['ma_lop'] }}</td><td class="small">{{ $d['ten_lop'] }}</td><td class="so">{{ $d['so_sv'] }}</td>
                                    <td class="so">{{ DinhDang::tien($d['da_thu']) }}</td><td class="so">{{ DinhDang::tien($d['chua_thu']) }}</td>
                                    <td class="so">{{ $d['ty_le'] === null ? 'ngoài DS' : DinhDang::tyLe($d['ty_le']) }}</td>
                                    <td class="so fw-semibold">{{ $d['du_kien_chi'] === null ? '—' : DinhDang::tien($d['du_kien_chi']) }}</td>
                                </tr>
                            @endforeach
                            </tbody>
                            <tfoot class="table-group-divider fw-bold"><tr><td colspan="3">Tổng cộng</td><td class="so">{{ DinhDang::tien($doanhThu->sum('da_thu')) }}</td><td class="so">{{ DinhDang::tien($doanhThu->sum('chua_thu')) }}</td><td></td><td class="so">{{ DinhDang::tien($doanhThu->sum('du_kien_chi')) }}</td></tr></tfoot>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif
@endsection
