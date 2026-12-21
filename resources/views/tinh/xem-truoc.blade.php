@extends('layouts.app')
@section('title', $phien->nhanMucDich())
@section('tieu_de_phu', $donVi->ma.' – '.$donVi->ten)
@php
    use App\Support\DinhDang; use App\Enums\LyDoBiLoai; use App\Services\QuyetToan\PhienTinh;
    $laThi = $phien->loai === App\Enums\LoaiQuyetToan::Thi;
    $doiChieu = $phien->mucDich === PhienTinh::DOI_CHIEU;
    $demLyDo = collect($kq->biLoai)->countBy('ly_do');
    $tienLyDo = collect($kq->biLoai)->groupBy('ly_do')->map(fn ($g) => $g->sum('phai_thu'));
@endphp
@section('content')
<div class="card mb-3">
    <div class="card-body d-flex flex-wrap gap-3 align-items-center">
        <div class="flex-grow-1">
            <div class="text-body-secondary small text-uppercase fw-semibold">{{ $phien->nhanMucDich() }}{{ $phieu ? ' · '.$phieu->so_phieu : '' }}</div>
            <div class="h5 fw-bold mb-1">{{ $donVi->ma }} – {{ $donVi->ten }}</div>
            <div class="small">
                @if ($laThi) {{ \App\Support\KyHoc::nhanNhhk($phien->nhhk) }} · Hệ TT · % thi: {{ DinhDang::tyLe($donVi->ty_le_thi ?? 0) }}
                @else Hệ {{ $phien->he->value }} · Từ <b>{{ \Carbon\Carbon::parse($phien->tuNgay)->format('d/m/Y') }}</b> đến <b>{{ \Carbon\Carbon::parse($phien->denNgay)->format('d/m/Y') }}</b>
                    @if ($phien->namHoc) · Năm học {{ $phien->namHoc }} · Đợt {{ $phien->dot }} @endif
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 khong-in">
            <x-nut-xuat :pdf="route('tinh.xuat', [$phien->ma, 'pdf'])" :excel="route('tinh.xuat', [$phien->ma, 'excel'])" />
            <a href="{{ route('tinh.tai', $phien->ma) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-repeat me-1"></i>Lấy lại dữ liệu</a>
            @if (! $doiChieu && auth()->user()->laNoiBo())
                <form method="POST" action="{{ route('tinh.luu', $phien->ma) }}"
                      data-xac-nhan="{{ $phien->mucDich === PhienTinh::TINH_LAI ? 'Thay toàn bộ số liệu của phiếu bằng kết quả vừa tính?' : 'Lưu phiếu ở trạng thái <b>Nháp</b>? Các dòng trong phiếu sẽ được khóa, không phiếu nào khác tính trùng được.' }}"
                      data-tieu-de="Lưu phiếu" data-chu-nut="Lưu phiếu">
                    @csrf
                    <button class="btn btn-sm btn-primary" @disabled($kq->biChan() || $kq->duocTinh === [])><i class="bi bi-save me-1"></i>{{ $phien->mucDich === PhienTinh::TINH_LAI ? 'Lưu kết quả tính lại' : 'Lưu phiếu' }}</button>
                </form>
            @endif
        </div>
    </div>
</div>

@if ($kq->biChan())
    <div class="alert alert-danger">
        <div class="fw-semibold"><i class="bi bi-shield-exclamation me-1"></i>Có {{ count($kq->trungChan) }} dòng trùng với phiếu khác. Không lưu được phiếu; kế toán cần kiểm tra lại.</div>
        <div class="table-responsive bang-cuon mt-2" style="max-height: 280px">
            <table class="table table-sm table-bordered bg-white mb-0">
                <thead><tr><th>MSSV</th><th>Họ tên</th><th>Môn</th><th>Nhóm</th><th>Hóa đơn</th><th class="so">Tiền</th><th>Trùng với</th></tr></thead>
                <tbody>@foreach ($kq->trungChan as $d)<tr><td>{{ $d['ma_sv'] }}</td><td>{{ $d['ho_lot'] }} {{ $d['ten'] }}</td><td>{{ $d['ma_mh'] }}</td><td>{{ $d['nhom_to'] }}</td><td>{{ $d['so_invoice'] }}</td><td class="so">{{ DinhDang::tien($d['phai_thu']) }}</td><td>{{ $d['trung_voi'] }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    </div>
@endif

@foreach ($kq->canhBao as $cb)
    <div class="alert alert-warning py-2 d-flex align-items-center gap-2"><i class="bi bi-exclamation-triangle"></i><div>{{ $cb }}</div></div>
@endforeach

<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3"><x-the-so nhan="Tổng tiền SV đóng" :so="DinhDang::tien($kq->tongTienSv())" icon="bi-cash-stack" mau="primary" :phu="count($kq->duocTinh).' dòng môn'" /></div>
    <div class="col-6 col-lg-3"><x-the-so nhan="Chia cho đơn vị" :so="DinhDang::tien($kq->tienQuyetToan())" icon="bi-bank" mau="success" /></div>
    <div class="col-6 col-lg-3"><x-the-so nhan="Số sinh viên" :so="$kq->soSv()" icon="bi-people" mau="info" /></div>
    <div class="col-6 col-lg-3"><x-the-so nhan="Không tính" :so="count($kq->biLoai)" icon="bi-slash-circle" mau="secondary" :phu="$kq->soDongDaCoTrongPhieuTruoc ? $kq->soDongDaCoTrongPhieuTruoc.' dòng đã có ở phiếu trước' : null" /></div>
</div>

<div class="card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-tong-hop">Tổng hợp theo {{ $laThi ? 'môn' : 'lớp' }} <span class="badge text-bg-light">{{ count($kq->tongHop) }}</span></button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-chi-tiet">{{ $doiChieu ? 'Chưa quyết toán' : 'Chi tiết sinh viên' }} <span class="badge text-bg-light">{{ count($kq->duocTinh) }}</span></button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-khong-tinh">{{ $doiChieu ? 'Đã quyết toán / không tính' : 'Không tính' }} <span class="badge text-bg-light">{{ count($kq->biLoai) }}</span></button></li>
        </ul>
    </div>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-tong-hop">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>#</th><th>{{ $laThi ? 'Mã môn' : 'Mã lớp' }}</th><th>{{ $laThi ? 'Tên môn' : 'Tên lớp' }}</th><th class="so">Số SV</th><th class="so">Tổng thu</th><th class="so">Phần trăm</th><th class="so">Tổng chi cho ĐVLK</th>@if (! $doiChieu && auth()->user()->laNoiBo())<th class="khong-in"></th>@endif</tr></thead>
                    <tbody>
                    @forelse ($kq->tongHop as $i => $th)
                        <tr class="{{ $th['ty_le'] === 0 ? 'table-warning' : '' }}">
                            <td>{{ $i + 1 }}</td><td class="fw-semibold">{{ $th['ma_mh'] ?? $th['ma_lop'] }}</td><td>{{ $th['ten_mh'] ?? $th['ten_lop'] }}</td>
                            <td class="so">{{ $th['so_sv'] }}</td><td class="so">{{ DinhDang::tien($th['tong_tien']) }}</td><td class="so">{{ DinhDang::tyLe($th['ty_le']) }}</td><td class="so fw-semibold">{{ DinhDang::tien($th['tien_chi']) }}</td>
                            @if (! $doiChieu && auth()->user()->laNoiBo())
                                <td class="text-end khong-in">
                                    <button class="btn btn-sm btn-link" data-bs-toggle="modal" data-bs-target="#hop-de-nghi" data-ma-lop="{{ $th['ma_lop'] ?? '' }}" data-ty-le="{{ $th['ty_le'] }}" data-loai="{{ $laThi ? 'sua_ty_le_thi' : 'sua_ty_le_lop' }}"><i class="bi bi-percent"></i> Đề nghị sửa %</button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-trong icon="bi-inbox" chu="Không có dòng nào được tính." /></td></tr>
                    @endforelse
                    </tbody>
                    @if ($kq->tongHop)
                        <tfoot><tr><td colspan="3">Tổng cộng</td><td class="so">{{ $kq->soSv() }}</td><td class="so">{{ DinhDang::tien($kq->tongTienSv()) }}</td><td></td><td class="so">{{ DinhDang::tien($kq->tienQuyetToan()) }}</td>@if (! $doiChieu && auth()->user()->laNoiBo())<td class="khong-in"></td>@endif</tr></tfoot>
                    @endif
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="tab-chi-tiet">
            <div class="p-3 pb-0"><input type="search" class="form-control form-control-sm" style="max-width: 320px" placeholder="Tìm MSSV, họ tên, lớp, môn…" data-loc-bang="#bang-chi-tiet"></div>
            @include('tinh.partials.bang-dong', ['id' => 'bang-chi-tiet', 'dong' => $kq->duocTinh, 'laThi' => $laThi, 'coTyLe' => true])
        </div>
        <div class="tab-pane fade" id="tab-khong-tinh">
            <div class="p-3 d-flex flex-wrap gap-2">
                @foreach ($demLyDo as $lyDo => $so)
                    @php $ld = LyDoBiLoai::from($lyDo); @endphp
                    <span class="badge text-bg-{{ $ld->mau() }} border p-2">{{ $ld->nhan() }}: {{ $so }} dòng · {{ DinhDang::tien($tienLyDo[$lyDo]) }} đ</span>
                @endforeach
                <input type="search" class="form-control form-control-sm ms-auto" style="max-width: 280px" placeholder="Tìm…" data-loc-bang="#bang-khong-tinh">
            </div>
            <div class="table-responsive bang-cuon">
                <table class="table table-sm table-hover mb-0" id="bang-khong-tinh">
                    <thead><tr><th>Lý do</th><th>Chi tiết</th><th>MSSV</th><th>Họ tên</th><th>{{ $laThi ? 'Nơi thi' : 'Lớp' }}</th><th>Môn</th><th>Nhóm</th><th>Ngày đóng</th><th class="so">Tiền</th></tr></thead>
                    <tbody>
                    @forelse ($kq->biLoai as $b)
                        @php $ld = LyDoBiLoai::from($b['ly_do']); preg_match('/Phiếu (\S+)/u', (string) $b['chi_tiet_ly_do'], $m); $pp = isset($m[1]) ? ($trangThaiPhieu[$m[1]] ?? null) : null; @endphp
                        <tr>
                            <td><span class="badge text-bg-{{ $ld->mau() }} border">{{ $ld->nhan() }}</span></td>
                            <td class="small">{{ $b['chi_tiet_ly_do'] }} @if ($pp)<x-trang-thai :tt="$pp->trang_thai" />@endif</td>
                            <td>{{ $b['ma_sv'] }}</td><td>{{ $b['ho_ten'] }}</td><td>{{ $laThi ? $b['ma_dp_thi'] : $b['ma_lop'] }}
                                @if ($ld === LyDoBiLoai::LopChuaCo && auth()->user()->laNoiBo())
                                    <button class="btn btn-link btn-sm p-0 ms-1" data-bs-toggle="modal" data-bs-target="#hop-de-nghi" data-loai="them_lop" data-ma-lop="{{ $b['ma_lop'] }}" data-ty-le="0" title="Đề nghị thêm lớp vào đơn vị"><i class="bi bi-plus-circle"></i></button>
                                @endif</td><td>{{ $b['ma_mh'] }}</td><td>{{ $b['nhom_to'] }}</td>
                            <td class="small">{{ $b['ngay_dong'] ? \Carbon\Carbon::parse($b['ngay_dong'])->format('d/m/Y') : '' }}</td><td class="so">{{ DinhDang::tien($b['phai_thu']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9"><x-trong icon="bi-check2-all" chu="Không có dòng nào bị loại." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if (! $doiChieu && auth()->user()->laNoiBo())
    @include('quyet-toan.partials.hop-de-nghi', ['donViId' => $donVi->id, 'phieuId' => $phieu?->id])
@endif
@endsection
