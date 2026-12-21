@extends('layouts.app')
@section('title', 'Thống kê')
@section('tieu_de', 'Thống kê quyết toán')
@section('duong_dan')
    <li>Quyết toán</li>
    <li class="active">Thống kê</li>
@endsection
@php use App\Support\DinhDang; use App\Enums\LoaiQuyetToan; use App\Enums\TrangThaiQuyetToan; $max = max(1, $theoNam->max('tien_sv') ?? 1); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <form method="GET" class="ms-auto d-flex flex-wrap gap-2">
        <select name="loai" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
            <option value="">Học phí và thi</option>
            @foreach (LoaiQuyetToan::cases() as $l)<option value="{{ $l->value }}" @selected($loai === $l)>{{ $l->nhan() }}</option>@endforeach
        </select>
        <select name="nam_hoc" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto">
            <option value="">Mọi năm học</option>
            @foreach ($cacNam as $n)<option value="{{ $n }}" @selected($namHoc === $n)>{{ $n }}</option>@endforeach
        </select>
    </form>
    <x-nut-xuat-ds />
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3"><x-the-so icon="bi-files" mau="secondary" nhan="Số phiếu" :so="$tong['so_phieu']" :phu="($tong['dem']['hoan_tat'] ?? 0).' hoàn tất'" /></div>
    <div class="col-6 col-xl-3"><x-the-so icon="bi-cash-stack" mau="primary" nhan="Tổng tiền SV đóng" :so="DinhDang::tien($tong['tien_sv'])" /></div>
    <div class="col-6 col-xl-3"><x-the-so icon="bi-bank" mau="info" nhan="Thực chi cho ĐVLK" :so="DinhDang::tien($tong['chi'])" :phu="$tong['tien_sv'] ? round($tong['chi'] * 100 / $tong['tien_sv'], 1).'% tiền SV' : null" /></div>
    <div class="col-6 col-xl-3"><x-the-so icon="bi-check2-circle" mau="success" nhan="Đã hoàn tất chi" :so="DinhDang::tien($tong['da_chi'])" /></div>
</div>

<div class="row g-3">
    <div class="col-xl-5">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-bar-chart me-1"></i>Theo năm học</h2></div>
            <div class="card-body">
                @if ($theoNam->isEmpty())
                    <x-trong icon="bi-bar-chart" chu="Chưa có phiếu." />
                @else
                    <div class="bieu-do-cot">
                        @foreach ($theoNam as $n)
                            <a class="cot text-decoration-none" href="{{ request()->fullUrlWithQuery(['nam_hoc' => $n['nam']]) }}" title="{{ $n['nam'] }}: tiền SV {{ DinhDang::tien($n['tien_sv']) }} · chi {{ DinhDang::tien($n['chi']) }}">
                                <div class="d-flex align-items-end gap-1 w-100 justify-content-center" style="height:100%">
                                    <div class="thanh" style="height:{{ max(2, round($n['tien_sv'] * 100 / $max)) }}%"></div>
                                    <div class="thanh phu" style="height:{{ max(2, round($n['chi'] * 100 / $max)) }}%"></div>
                                </div>
                                <div class="nhan-cot {{ $namHoc === $n['nam'] ? 'fw-bold text-primary' : '' }}">{{ $n['nam'] }}</div>
                            </a>
                        @endforeach
                    </div>
                    <div class="small mt-2"><span class="badge" style="background:var(--bs-primary)">&nbsp;</span> Tiền SV đóng &nbsp; <span class="badge" style="background:var(--bs-success)">&nbsp;</span> Thực chi</div>
                @endif
            </div>
        </div>
    </div>
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-building me-1"></i>Theo đơn vị {{ $namHoc ? '· '.$namHoc : '' }}</h2></div>
            <div class="table-responsive bang-cuon">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th>Đơn vị</th><th class="so">Phiếu</th><th class="so">Tiền SV</th><th class="so">Thực chi</th><th class="so an-tren-dt">Đã hoàn tất</th></tr></thead>
                    <tbody>
                    @forelse ($theoDonVi as $d)
                        <tr><td><b>{{ $d['ma'] }}</b> <span class="small text-body-secondary d-none d-md-inline">{{ \Illuminate\Support\Str::limit($d['ten'], 34) }}</span></td>
                            <td class="so">{{ $d['so_phieu'] }}@if ($d['dang_xu_ly'])<span class="badge text-bg-warning ms-1" title="Phiếu chưa hoàn tất">{{ $d['dang_xu_ly'] }}</span>@endif</td>
                            <td class="so">{{ DinhDang::tien($d['tien_sv']) }}</td><td class="so fw-semibold">{{ DinhDang::tien($d['chi']) }}</td><td class="so an-tren-dt">{{ DinhDang::tien($d['da_chi']) }}</td></tr>
                    @empty
                        <tr><td colspan="5"><x-trong icon="bi-building" chu="Chưa có phiếu." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
