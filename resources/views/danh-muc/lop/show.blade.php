@extends('layouts.app')
@section('title', 'Lớp '.$lop->ma_lop)
@section('tieu_de', 'Lớp')
@section('tieu_de_phu', $lop->ma_lop)
@section('duong_dan')
    <li>Danh mục</li>
    <li><a href="{{ route('danh-muc.lop.index') }}">Lớp</a></li>
    <li class="active">{{ $lop->ma_lop }}</li>
@endsection
@php use App\Support\DinhDang; $admin = auth()->user()->laAdmin(); @endphp
@section('content')
<div class="text-body-secondary mb-3">{{ $lop->ten_lop }} · Hệ {{ $lop->ma_he?->value ?? '?' }} · {{ $lop->ten_nganh }} {{ $lop->nien_khoa }} · API báo đơn vị <b>{{ $lop->ma_dp ?? '—' }}</b>
    · nguồn {{ $lop->nguon === 'api' ? 'API' : 'dữ liệu cũ' }}</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-bank me-1"></i>Đơn vị nhận tiền của lớp</h2></div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Đơn vị</th><th class="so">%</th><th>Hợp đồng</th><th>Nguồn</th>@if ($admin)<th></th>@endif</tr></thead>
                    <tbody>
                    @forelse ($lop->phanCong as $pc)
                        <tr>
                            <td><a href="{{ route('danh-muc.don-vi.show', $pc->donVi) }}" class="fw-semibold text-decoration-none">{{ $pc->donVi->ma }}</a> <span class="small text-body-secondary">{{ $pc->donVi->ten }}</span>
                                @unless ($pc->donVi->con_quyet_toan)<span class="badge text-bg-secondary-subtle border">ngừng</span>@endunless</td>
                            <td class="so fw-semibold">{{ DinhDang::tyLe($pc->ty_le) }}</td>
                            <td class="small">{{ trim($pc->so_hop_dong.' '.$pc->nam_hop_dong) ?: '—' }}</td>
                            <td class="small">{{ $pc->nguon->nhan() }}@if ($pc->saoChepTu) từ {{ $pc->saoChepTu->ma }}@endif</td>
                            @if ($admin)<td class="text-end"><button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#hop-sua-pc" data-url="{{ route('danh-muc.lop.sua-phan-cong', $pc) }}" data-ma="{{ $pc->ma_lop }} – {{ $pc->donVi->ma }}" data-ty-le="{{ DinhDang::tyLe($pc->ty_le, false) }}" data-so-hd="{{ $pc->so_hop_dong }}" data-nam-hd="{{ $pc->nam_hop_dong }}"><i class="bi bi-pencil"></i></button></td>@endif
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-trong icon="bi-exclamation-circle" chu="Lớp chưa có đơn vị nhận tiền — tiền của lớp sẽ nằm ở mục 'Không tính' khi quyết toán." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            @if ($admin)
                <form method="POST" action="{{ route('danh-muc.lop.gan') }}" class="card-footer d-flex flex-wrap gap-2 align-items-center">@csrf
                    <input type="hidden" name="ma_lop[]" value="{{ $lop->ma_lop }}">
                    <span class="small fw-semibold">Thêm đơn vị nhận:</span>
                    <select name="don_vi_id" class="form-select form-select-sm chon-tim" style="max-width:300px" required>
                        <option value="">— chọn —</option>
                        @foreach ($cacDonVi as $dv)<option value="{{ $dv->id }}">{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach
                    </select>
                    <div class="input-group input-group-sm" style="width:110px"><input name="ty_le" class="form-control" placeholder="%" required><span class="input-group-text">%</span></div>
                    <button class="btn btn-sm btn-primary">Thêm</button>
                </form>
            @endif
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-file-earmark-text me-1"></i>Phiếu quyết toán có lớp này</h2></div>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Phiếu</th><th class="so">Tổng thu</th><th class="so">%</th><th class="so">Chi</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    @forelse ($phieu as $th)
                        <tr><td><a href="{{ route('quyet-toan.show', $th->quyet_toan_id) }}" class="text-decoration-none">{{ $th->quyetToan?->so_phieu }}</a></td>
                            <td class="so">{{ DinhDang::tien($th->tong_tien) }}</td><td class="so">{{ DinhDang::tyLe($th->ty_le) }}</td><td class="so">{{ DinhDang::tien($th->tien_chi) }}</td>
                            <td>@if ($th->quyetToan)<x-trang-thai :tt="$th->quyetToan->trang_thai" />@endif</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-body-secondary small p-3">Chưa có phiếu nào trong hệ thống mới.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-clock-history me-1"></i>Lịch sử %</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($lichSu as $ls)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between"><b>{{ $ls->donVi->ma }}</b><span class="text-body-secondary">{{ $ls->created_at->format('d/m/Y H:i') }}</span></div>
                        <div>{{ $ls->ty_le_cu === null ? 'mới' : DinhDang::tyLe($ls->ty_le_cu) }} → <b>{{ DinhDang::tyLe($ls->ty_le_moi) }}</b> · {{ $ls->nguon->nhan() }} · {{ $ls->nguoi?->ho_ten ?? 'hệ thống' }}</div>
                        @if ($ls->ly_do)<div class="text-body-secondary">{{ $ls->ly_do }}</div>@endif
                    </li>
                @empty
                    <li class="list-group-item text-body-secondary">Chưa có thay đổi.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@if ($admin) @include('danh-muc.partials.hop-sua-phan-cong') @endif
@endsection
