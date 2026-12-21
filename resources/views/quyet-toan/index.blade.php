@extends('layouts.app')
@section('title', $loai->nhan())
@section('tieu_de_phu', 'danh sách phiếu')
@section('duong_dan')
    <li>Quyết toán</li>
    <li class="active">{{ $loai->nhan() }}</li>
@endsection
@php use App\Enums\TrangThaiQuyetToan; use App\Support\DinhDang; use App\Support\KyHoc; @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    @can('create', App\Models\QuyetToan::class)
        <a href="{{ route('quyet-toan.create', $loai->duongDan()) }}" class="btn btn-primary ms-auto"><i class="bi bi-plus-lg me-1"></i>Tạo phiếu</a>
    @endcan
</div>

<div class="row g-3 mb-3">
    @foreach (auth()->user()->laNoiBo() ? TrangThaiQuyetToan::cases() : TrangThaiQuyetToan::trangThaiDvlkThay() as $tt)
        @php $r = $demTrangThai[$tt->value] ?? null; @endphp
        <div class="col-6 col-xl">
            <a href="{{ request()->fullUrlWithQuery(['trang_thai' => request('trang_thai') === $tt->value ? null : $tt->value, 'page' => null]) }}" class="text-decoration-none">
                <div class="the-so d-flex align-items-center gap-3 {{ request('trang_thai') === $tt->value ? 'border border-2 border-primary' : '' }}">
                    <div class="bieu-tuong bg-{{ $tt->mau() }}-subtle text-{{ $tt->mau() === 'secondary' ? 'secondary' : $tt->mau() }}"><i class="bi {{ $tt->bieuTuong() }}"></i></div>
                    <div><div class="nhan">{{ $tt->nhan() }}</div><div class="so">{{ $r->so ?? 0 }}</div><div class="small text-body-secondary">{{ DinhDang::tien((int) ($r->tien ?? 0)) }} đ</div></div>
                </div>
            </a>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap gap-2 align-items-center">
        <form class="d-flex flex-wrap gap-2 flex-grow-1" method="GET">
            @if (request('trang_thai'))<input type="hidden" name="trang_thai" value="{{ request('trang_thai') }}">@endif
            <input type="search" name="tim" value="{{ request('tim') }}" class="form-control form-control-sm" style="max-width: 240px" placeholder="Tìm số phiếu, tên đơn vị…">
            @if ($loai === App\Enums\LoaiQuyetToan::HocPhi)
                <select name="nam_hoc" class="form-select form-select-sm" style="max-width: 170px" onchange="this.form.submit()">
                    <option value="">Mọi năm học</option>
                    @foreach (KyHoc::danhSachNamHoc() as $nh)<option value="{{ $nh }}" @selected(request('nam_hoc') === $nh)>{{ $nh }}</option>@endforeach
                </select>
            @else
                <select name="nhhk" class="form-select form-select-sm" style="max-width: 170px" onchange="this.form.submit()">
                    <option value="">Mọi học kỳ</option>
                    @foreach (KyHoc::danhSachHocKy() as $ma => $nhan)<option value="{{ $ma }}" @selected(request('nhhk') === (string) $ma)>{{ $nhan }}</option>@endforeach
                </select>
            @endif
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Lọc</button>
            @if (request()->hasAny(['tim', 'nam_hoc', 'nhhk', 'trang_thai']))<a href="{{ route('quyet-toan.index', $loai->duongDan()) }}" class="btn btn-sm btn-link">Bỏ lọc</a>@endif
        </form>
        <span class="small text-body-secondary">{{ $dangXem['tat_ca'] ? 'Tất cả đơn vị' : 'Đơn vị '.$dangXem['don_vi']?->ma }} · {{ $phieu->total() }} phiếu</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr>
                <th>Số phiếu</th><th>Đơn vị</th><th>Kỳ</th><th class="so">Tổng tiền SV</th><th class="so">Thực chi</th><th>Trạng thái</th><th class="an-tren-dt">Cập nhật</th>
            </tr></thead>
            <tbody>
            @forelse ($phieu as $p)
                <tr style="cursor:pointer" onclick="location.href='{{ route('quyet-toan.show', $p) }}'">
                    <td><a href="{{ route('quyet-toan.show', $p) }}" class="fw-semibold text-decoration-none">{{ $p->so_phieu }}</a>
                        @if ($p->laPhieuBoSung())<span class="badge text-bg-light border ms-1">Bổ sung</span>@endif</td>
                    <td><span class="fw-semibold">{{ $p->donVi->ma }}</span> <span class="text-body-secondary small d-none d-lg-inline">{{ \Illuminate\Support\Str::limit($p->ten_don_vi, 40) }}</span></td>
                    <td class="small">{{ $p->loai === App\Enums\LoaiQuyetToan::Thi ? KyHoc::nhanNhhk($p->nhhk) : $p->nam_hoc.' · Đợt '.$p->dot }} <span class="badge text-bg-light border">{{ $p->he->value }}</span></td>
                    <td class="so">{{ DinhDang::tien($p->tong_tien_sv) }}</td>
                    <td class="so fw-semibold">{{ DinhDang::tien($p->thuc_chi) }}</td>
                    <td><x-trang-thai :tt="$p->trang_thai" /></td>
                    <td class="small text-body-secondary an-tren-dt">{{ $p->updated_at->format('d/m/Y H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="7"><x-trong icon="bi-file-earmark-text" chu="Chưa có phiếu nào." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($phieu->hasPages())<div class="card-footer">{{ $phieu->links() }}</div>@endif
</div>
@endsection
