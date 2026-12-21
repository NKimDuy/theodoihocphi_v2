@extends('layouts.app')
@section('title', $phieu->so_phieu)
@section('tieu_de', $phieu->loai->nhan())
@section('tieu_de_phu', 'phiếu '.$phieu->so_phieu)
@section('duong_dan')
    <li><a href="{{ route('quyet-toan.index', $phieu->loai->duongDan()) }}">{{ $phieu->loai->nhan() }}</a></li>
    <li class="active">{{ $phieu->so_phieu }}</li>
@endsection
@php
    use App\Enums\HanhDongQuyetToan as HD; use App\Enums\TrangThaiQuyetToan as TT; use App\Enums\LyDoBiLoai; use App\Support\DinhDang;
    $laThi = $phieu->loai === App\Enums\LoaiQuyetToan::Thi;
    $buoc = [TT::Nhap, TT::ChoDvlk, TT::DvlkDaXacNhan, TT::HoanTat];
    $viTri = array_search($phieu->trang_thai, $buoc, true);
    $u = auth()->user();
@endphp
@section('content')
<div class="card mb-3">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-3 align-items-start">
            <div class="flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <div class="h4 fw-bold mb-0">{{ $phieu->so_phieu }}</div>
                    <x-trang-thai :tt="$phieu->trang_thai" />
                    @if ($phieu->laPhieuBoSung())<a href="{{ route('quyet-toan.show', $phieu->phieuGoc) }}" class="badge text-bg-light border text-decoration-none">Bổ sung cho {{ $phieu->phieuGoc->so_phieu }}</a>@endif
                </div>
                <div class="fw-semibold">{{ $phieu->donVi->ma }} – {{ $phieu->ten_don_vi }}</div>
                <div class="small text-body-secondary">{{ $phieu->loai->nhan() }} · Hệ {{ $phieu->he->value }} · {{ $phieu->nhan_ky }}</div>
                <div class="small text-body-secondary">Lập bởi {{ $phieu->nguoiTao->ho_ten }} lúc {{ $phieu->created_at->format('d/m/Y H:i') }}@if ($phieu->ngay_chi) · Ngày chi {{ $phieu->ngay_chi->format('d/m/Y') }}@endif</div>
            </div>
            <div class="d-flex flex-wrap gap-2 khong-in">
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-download me-1"></i>Xuất file</button>
                    <ul class="dropdown-menu dropdown-menu-end shadow">
                        <li class="dropdown-header">{{ $laThi ? 'Bảng quyết toán chi phí tổ chức thi' : 'Bảng quyết toán học phí' }}</li>
                        <li><a class="dropdown-item" target="_blank" href="{{ route('quyet-toan.xuat', [$phieu, 'quyet-toan', 'pdf']) }}"><i class="bi bi-filetype-pdf text-danger me-2"></i>PDF</a></li>
                        <li><a class="dropdown-item" href="{{ route('quyet-toan.xuat', [$phieu, 'quyet-toan', 'excel']) }}"><i class="bi bi-file-earmark-excel text-success me-2"></i>Excel (đủ các sheet)</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li class="dropdown-header">{{ $laThi ? 'Danh sách SV đăng ký dự thi' : 'Danh sách đóng học phí' }}</li>
                        <li><a class="dropdown-item" target="_blank" href="{{ route('quyet-toan.xuat', [$phieu, 'danh-sach', 'pdf']) }}"><i class="bi bi-filetype-pdf text-danger me-2"></i>PDF{{ $laThi ? '' : ' (mỗi lớp một trang)' }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('quyet-toan.xuat', [$phieu, 'danh-sach', 'excel']) }}"><i class="bi bi-file-earmark-excel text-success me-2"></i>Excel</a></li>
                    </ul>
                </div>
                @include('quyet-toan.partials.nut-hanh-dong')
            </div>
        </div>
        <div class="buoc-quy-trinh mt-3">
            @foreach ($buoc as $i => $b)
                @if ($u->laNoiBo() || $b !== TT::Nhap)
                    <div class="buoc {{ $i < $viTri ? 'xong' : ($i === $viTri ? 'dang' : '') }}"><i class="bi {{ $i < $viTri ? 'bi-check-circle-fill' : $b->bieuTuong() }} me-1"></i>{{ $b->nhan() }}</div>
                @endif
            @endforeach
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-lg"><x-the-so nhan="Tổng tiền SV đóng" :so="DinhDang::tien($phieu->tong_tien_sv)" icon="bi-cash-stack" mau="primary" /></div>
    <div class="col-6 col-lg"><x-the-so nhan="Tiền quyết toán" :so="DinhDang::tien($phieu->tien_quyet_toan)" icon="bi-bank" mau="info" /></div>
    <div class="col-6 col-lg"><x-the-so nhan="Chi bổ sung" :so="DinhDang::tien($phieu->tien_bo_sung)" icon="bi-plus-slash-minus" mau="warning" /></div>
    <div class="col-6 col-lg"><x-the-so nhan="Thực chi" :so="DinhDang::tien($phieu->thuc_chi)" icon="bi-wallet2" mau="success" /></div>
    <div class="col-12 col-lg"><x-the-so nhan="Sinh viên" :so="$chiTiet->pluck('ma_sv')->unique()->count()" icon="bi-people" mau="secondary" :phu="$chiTiet->count().' dòng môn'" /></div>
</div>

<div class="row g-3">
<div class="col-xl-9">
<div class="card">
    <div class="card-header">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-tong-hop">Tổng hợp</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-chi-tiet">Sinh viên <span class="badge text-bg-light">{{ $chiTiet->count() }}</span></button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-khong-tinh">Không tính <span class="badge text-bg-light">{{ $biLoai->count() }}</span></button></li>
            @if ($phieu->trang_thai === TT::HoanTat || $phieu->chiBoSung->isNotEmpty())
                <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-khoan">Chi bổ sung <span class="badge text-bg-light">{{ $phieu->chiBoSung->count() }}</span></button></li>
            @endif
        </ul>
    </div>
    <div class="tab-content">
        <div class="tab-pane fade show active" id="tab-tong-hop">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead><tr><th>#</th><th>{{ $laThi ? 'Mã môn' : 'Mã lớp' }}</th><th>{{ $laThi ? 'Tên môn' : 'Tên lớp' }}</th><th class="so">Số SV</th><th class="so">Tổng thu</th><th class="so">Phần trăm</th><th class="so">Tổng chi cho ĐVLK</th></tr></thead>
                    <tbody>
                    @foreach ($tongHop as $i => $th)
                        <tr class="{{ $th->ty_le === 0 ? 'table-warning' : '' }}"><td>{{ $i + 1 }}</td><td class="fw-semibold">{{ $th->ma_mh ?? $th->ma_lop }}</td><td>{{ $th->ten_mh ?? $th->ten_lop }}</td><td class="so">{{ $th->so_sv }}</td><td class="so">{{ DinhDang::tien($th->tong_tien) }}</td><td class="so">{{ DinhDang::tyLe($th->ty_le) }}</td><td class="so fw-semibold">{{ DinhDang::tien($th->tien_chi) }}</td></tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><td colspan="3">Tổng cộng</td><td class="so">{{ $chiTiet->pluck('ma_sv')->unique()->count() }}</td><td class="so">{{ DinhDang::tien($phieu->tong_tien_sv) }}</td><td></td><td class="so">{{ DinhDang::tien($phieu->tien_quyet_toan) }}</td></tr></tfoot>
                </table>
            </div>
            <div class="px-3 py-2 small text-body-secondary border-top">Số tiền bằng chữ: <i>{{ \App\Support\SoThanhChu::doc($phieu->thuc_chi) }} đồng</i>.</div>
        </div>
        <div class="tab-pane fade" id="tab-chi-tiet">
            <div class="p-3 pb-0"><input type="search" class="form-control form-control-sm" style="max-width: 320px" placeholder="Tìm MSSV, họ tên, lớp, môn…" data-loc-bang="#bang-chi-tiet"></div>
            @include('tinh.partials.bang-dong', ['id' => 'bang-chi-tiet', 'dong' => $chiTiet->map(fn ($c) => $c->toArray() + ['ngay_dong' => $c->ngay_dong?->toDateTimeString()])->all(), 'laThi' => $laThi])
        </div>
        <div class="tab-pane fade" id="tab-khong-tinh">
            <div class="p-3 pb-0 small text-body-secondary">Các dòng API trả về lúc tính phiếu nhưng không đưa vào phiếu. Những dòng này không bị khóa.</div>
            <div class="table-responsive bang-cuon">
                <table class="table table-sm table-hover mb-0">
                    <thead><tr><th>Lý do</th><th>Chi tiết</th><th>MSSV</th><th>Họ tên</th><th>Môn</th><th>Nhóm</th><th class="so">Tiền</th></tr></thead>
                    <tbody>
                    @forelse ($biLoai as $b)
                        <tr><td><span class="badge text-bg-{{ $b->ly_do->mau() }} border">{{ $b->ly_do->nhan() }}</span></td><td class="small">{{ $b->chi_tiet_ly_do }}</td><td>{{ $b->ma_sv }}</td><td>{{ $b->ho_ten }}</td><td>{{ $b->ma_mh }}</td><td>{{ $b->nhom_to }}</td><td class="so">{{ DinhDang::tien($b->phai_thu) }}</td></tr>
                    @empty
                        <tr><td colspan="7"><x-trong icon="bi-check2-all" chu="Không có dòng nào bị loại." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($phieu->trang_thai === TT::HoanTat || $phieu->chiBoSung->isNotEmpty())
            <div class="tab-pane fade" id="tab-khoan">@include('quyet-toan.partials.khoan-bo-sung')</div>
        @endif
    </div>
</div>
</div>

<div class="col-xl-3">
    @if ($u->laNoiBo() || $phieu->ghi_chu)
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-chat-left-text me-1"></i>Ghi chú</h3></div>
            <div class="card-body">
                @if ($u->laNoiBo())
                    <form method="POST" action="{{ route('quyet-toan.ghi-chu', $phieu) }}">@csrf @method('PUT')
                        <textarea name="ghi_chu" class="form-control form-control-sm mb-2" rows="3">{{ $phieu->ghi_chu }}</textarea>
                        <button class="btn btn-sm btn-outline-primary w-100">Lưu ghi chú</button>
                    </form>
                @else
                    <div class="small">{{ $phieu->ghi_chu }}</div>
                @endif
            </div>
        </div>
    @endif

    @if (! $phieu->laPhieuBoSung() && $phieu->phieuBoSung->isNotEmpty())
        <div class="card mb-3">
            <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-files me-1"></i>Phiếu bổ sung</h3></div>
            <ul class="list-group list-group-flush">
                @foreach ($phieu->phieuBoSung as $bs)
                    @can('view', $bs)<a href="{{ route('quyet-toan.show', $bs) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center small"><span>{{ $bs->so_phieu }}</span><x-trang-thai :tt="$bs->trang_thai" /></a>@endcan
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-clock-history me-1"></i>Lịch sử</h3></div>
        <div class="card-body">
            <div class="dong-thoi-gian">
                @foreach ($phieu->lichSu as $ls)
                    <div class="muc">
                        <div class="cham"><i class="bi {{ $ls->hanh_dong->bieuTuong() }}"></i></div>
                        <div class="small fw-semibold">{{ $ls->hanh_dong->nhan() }}</div>
                        <div class="small text-body-secondary">{{ $ls->nguoiThucHien?->ho_ten }} · {{ $ls->vai_tro->nhan() }}@if (! empty($ls->du_lieu['thay_vai_tro'])) <span class="badge text-bg-warning">thay ĐVLK</span>@endif</div>
                        <div class="small text-body-secondary">{{ $ls->created_at->format('d/m/Y H:i') }}</div>
                        @if ($ls->ly_do)<div class="small mt-1 p-2 bg-body-tertiary rounded">{{ $ls->ly_do }}</div>@endif
                        @if (! empty($ls->du_lieu['truoc']))<div class="small text-body-secondary">Tiền QT: {{ DinhDang::tien($ls->du_lieu['truoc']['tien_quyet_toan']) }} → {{ DinhDang::tien($ls->du_lieu['sau']['tien_quyet_toan']) }}</div>@endif
                        @if (! empty($ls->du_lieu['cu']['so_tien']) && isset($ls->du_lieu['moi']['so_tien']))<div class="small text-body-secondary">{{ DinhDang::tien($ls->du_lieu['cu']['so_tien']) }} → {{ DinhDang::tien($ls->du_lieu['moi']['so_tien']) }}</div>@endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
</div>
@endsection
