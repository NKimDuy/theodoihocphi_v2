@extends('layouts.app')
@section('title', 'Trang chủ')
@section('tieu_de_phu')Xin chào, {{ auth()->user()->ho_ten }} · {{ auth()->user()->vai_tro->nhan() }}{{ auth()->user()->chuc_danh ? ' · '.auth()->user()->chuc_danh->nhan() : '' }}@endsection
@php use App\Enums\TrangThaiQuyetToan as TT; use App\Support\DinhDang; $u = auth()->user(); @endphp
@section('content')

<div class="row g-3 mb-3">
    @foreach (['hoc_phi' => ['Quyết toán học phí', 'hoc-phi', 'bi-credit-card-2-front'], 'thi' => ['Quyết toán thi', 'thi', 'bi-journal-check']] as $loai => [$ten, $dd, $icon])
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header d-flex align-items-center"><h3 class="card-title h6 mb-0"><i class="bi {{ $icon }} me-1"></i>{{ $ten }}</h3><a href="{{ route('quyet-toan.index', $dd) }}" class="ms-auto small">Xem tất cả</a></div>
                <div class="card-body row g-2">
                    @foreach ($u->laNoiBo() ? TT::cases() : TT::trangThaiDvlkThay() as $tt)
                        <div class="col-6 col-md-3">
                            <a class="text-decoration-none" href="{{ route('quyet-toan.index', [$dd, 'trang_thai' => $tt->value]) }}">
                                <div class="p-2 rounded-3 bg-{{ $tt->mau() }}-subtle text-center">
                                    <div class="fs-4 fw-bold text-body">{{ $dem[$loai.'.'.$tt->value] ?? 0 }}</div>
                                    <div class="small text-body-secondary">{{ $tt->nhan() }}</div>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-7">
        @if ($choXacNhan->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-hourglass-split text-warning me-1"></i>{{ $u->laDvlk() ? 'Phiếu chờ đơn vị xác nhận' : 'Đang chờ ĐVLK xác nhận' }}</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($choXacNhan as $p)
                        <a href="{{ route('quyet-toan.show', $p) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div><div class="fw-semibold">{{ $p->so_phieu }}</div><div class="small text-body-secondary">{{ $p->donVi->ma }} · gửi {{ $p->gui_luc?->diffForHumans() }}</div></div>
                            <span class="fw-semibold">{{ DinhDang::tien($p->thuc_chi) }} đ</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        @if ($choChi->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-cash-coin text-success me-1"></i>ĐVLK đã đồng ý – chờ xác nhận chi</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($choChi as $p)
                        <a href="{{ route('quyet-toan.show', $p) }}" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                            <div><div class="fw-semibold">{{ $p->so_phieu }}</div><div class="small text-body-secondary">{{ $p->donVi->ma }} · đồng ý {{ $p->dvlk_xac_nhan_luc?->diffForHumans() }}</div></div>
                            <span class="fw-semibold">{{ DinhDang::tien($p->thuc_chi) }} đ</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endif
        @if ($biTraVe->isNotEmpty())
            <div class="card mb-3">
                <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-arrow-return-left text-danger me-1"></i>Phiếu đã bị yêu cầu điều chỉnh / thu hồi</h3></div>
                <div class="list-group list-group-flush">
                    @foreach ($biTraVe as $p)<a href="{{ route('quyet-toan.show', $p) }}" class="list-group-item list-group-item-action">{{ $p->so_phieu }} <span class="small text-body-secondary">· {{ $p->donVi->ma }}</span></a>@endforeach
                </div>
            </div>
        @endif
        <div class="card">
            <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-lightning-charge me-1"></i>Truy cập nhanh</h3></div>
            <div class="card-body row g-2">
                @foreach ([['tra-cuu.index', 'bi-search', 'Tra cứu đơn vị', 'Lớp, môn, tiền theo học kỳ'], ['doi-chieu.index', 'bi-clipboard2-check', 'Đối chiếu tiền đã đóng', 'Theo khoảng ngày bất kỳ'], ['sinh-vien.tim', 'bi-person-vcard', 'Tìm sinh viên', 'Theo MSSV']] as [$r, $i, $t, $m])
                    <div class="col-md-4"><a href="{{ route($r) }}" class="d-block p-3 rounded-3 border text-decoration-none h-100"><i class="bi {{ $i }} fs-4 text-primary"></i><div class="fw-semibold text-body mt-1">{{ $t }}</div><div class="small text-body-secondary">{{ $m }}</div></a></div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        @if ($u->laAdmin() && ($yeuCau || $lopChuaPhanCong))
            <div class="card mb-3 border-start border-4 border-warning">
                <div class="card-body">
                    <div class="fw-semibold mb-2"><i class="bi bi-bell me-1"></i>Việc của quản trị</div>
                    @if ($yeuCau)<a href="{{ route('yeu-cau.index') }}" class="d-block">{{ $yeuCau }} yêu cầu danh mục chờ duyệt</a>@endif
                    @if ($lopChuaPhanCong)<a href="{{ route('danh-muc.lop.index', ['chua_phan_cong' => 1]) }}" class="d-block">{{ $lopChuaPhanCong }} lớp chưa có đơn vị nhận tiền</a>@endif
                </div>
            </div>
        @endif
        <div class="card">
            <div class="card-header"><h3 class="card-title h6 mb-0"><i class="bi bi-activity me-1"></i>Hoạt động gần đây</h3></div>
            <div class="card-body">
                @forelse ($hoatDong as $ls)
                    <div class="d-flex gap-2 mb-3">
                        <i class="bi {{ $ls->hanh_dong->bieuTuong() }} text-primary mt-1"></i>
                        <div class="small">
                            <div><b>{{ $ls->hanh_dong->nhan() }}</b> · <a href="{{ route('quyet-toan.show', $ls->quyet_toan_id) }}">{{ $soPhieu[$ls->quyet_toan_id] ?? '' }}</a></div>
                            <div class="text-body-secondary">{{ $ls->nguoiThucHien?->ho_ten }} · {{ $ls->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <x-trong icon="bi-activity" chu="Chưa có hoạt động." />
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
