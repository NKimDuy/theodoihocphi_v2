@extends('layouts.app')
@section('title', 'Đơn vị '.$donVi->ma)
@section('tieu_de', 'Đơn vị liên kết')
@section('tieu_de_phu', $donVi->ma.' – '.$donVi->ten)
@section('duong_dan')
    <li>Danh mục</li>
    <li><a href="{{ route('danh-muc.don-vi.index') }}">Đơn vị</a></li>
    <li class="active">{{ $donVi->ma }}</li>
@endsection
@php use App\Support\DinhDang; $admin = auth()->user()->laAdmin(); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-start gap-2 mb-3">
    <div>
        <div class="small text-body-secondary">
            {{ $donVi->con_quyet_toan ? 'Còn quyết toán' : 'Ngừng quyết toán (vẫn làm được phiếu bổ sung từ phiếu cũ)' }} ·
            Nguồn {{ $donVi->nguon === 'api' ? 'API' : 'admin thêm' }}@if ($donVi->dong_bo_luc) · đồng bộ {{ $donVi->dong_bo_luc->format('d/m/Y H:i') }}@endif
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-diagram-3 me-1"></i>Lớp nhận tiền về đơn vị này <span class="badge text-bg-light border">{{ $lop->count() }}</span></h2>
                <div class="ms-auto d-flex gap-2">
                    <input type="search" class="form-control form-control-sm" style="width:180px" placeholder="Lọc nhanh…" data-loc-bang="#bang-lop">
                    <x-nut-xuat-ds />
                </div>
            </div>
            @if ($admin && $lop->isNotEmpty())
                <form method="POST" action="{{ route('danh-muc.lop.sao-chep') }}" id="form-sao-chep" class="card-body border-bottom py-2 d-none" data-tieu-de="Sao chép lớp" data-xac-nhan="Sao chép các lớp đã chọn (giữ nguyên %) sang đơn vị nhận? Lớp vẫn còn ở {{ $donVi->ma }}.">@csrf
                    <input type="hidden" name="tu_don_vi_id" value="{{ $donVi->id }}">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="small"><b class="so-chon">0</b> lớp đã chọn → sao chép sang</span>
                        <select name="den_don_vi_id" class="form-select form-select-sm chon-tim" style="max-width:320px" required>
                            <option value="">— đơn vị nhận —</option>
                            @foreach ($cacDonVi as $dv)<option value="{{ $dv->id }}">{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach
                        </select>
                        <button class="btn btn-sm btn-primary"><i class="bi bi-copy me-1"></i>Sao chép</button>
                    </div>
                </form>
            @endif
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="bang-lop">
                    <thead><tr>
                        @if ($admin)<th style="width:32px"><input type="checkbox" class="form-check-input" id="chon-het"></th>@endif
                        <th>Mã lớp</th><th>Tên lớp</th><th>Hệ</th><th class="so">%</th><th class="an-tren-dt">Hợp đồng</th><th class="an-tren-dt">Nguồn</th>@if ($admin)<th></th>@endif
                    </tr></thead>
                    <tbody>
                    @forelse ($lop as $pc)
                        <tr class="{{ $pc->ty_le === 0 ? 'table-warning' : '' }}">
                            @if ($admin)<td><input type="checkbox" class="form-check-input chon-lop" value="{{ $pc->ma_lop }}"></td>@endif
                            <td><a href="{{ route('danh-muc.lop.show', $pc->ma_lop) }}" class="fw-semibold text-decoration-none">{{ $pc->ma_lop }}</a></td>
                            <td class="small">{{ $pc->lop?->ten_lop }}</td>
                            <td><span class="badge text-bg-light border">{{ $pc->lop?->ma_he?->value ?? '?' }}</span></td>
                            <td class="so fw-semibold">{{ DinhDang::tyLe($pc->ty_le) }}</td>
                            <td class="an-tren-dt small">{{ trim($pc->so_hop_dong.' '.$pc->nam_hop_dong) ?: '—' }}</td>
                            <td class="an-tren-dt small text-body-secondary">{{ $pc->nguon->nhan() }}@if ($pc->saoChepTu) từ {{ $pc->saoChepTu->ma }}@endif</td>
                            @if ($admin)
                                <td class="text-end text-nowrap">
                                    <button class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#hop-sua-pc" data-url="{{ route('danh-muc.lop.sua-phan-cong', $pc) }}" data-ma="{{ $pc->ma_lop }}" data-ty-le="{{ DinhDang::tyLe($pc->ty_le, false) }}" data-so-hd="{{ $pc->so_hop_dong }}" data-nam-hd="{{ $pc->nam_hop_dong }}" title="Sửa"><i class="bi bi-pencil"></i></button>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="8"><x-trong icon="bi-diagram-3" chu="Đơn vị chưa có lớp nào." /></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-info-circle me-1"></i>Thông tin đơn vị</h2></div>
            @if ($admin)
                <form class="card-body" method="POST" action="{{ route('danh-muc.don-vi.update', $donVi) }}">@csrf @method('PUT')
                    @if ($donVi->nguon === 'admin_them')
                        <div class="mb-2"><label class="form-label small fw-semibold">Tên đơn vị</label><input name="ten" class="form-control form-control-sm" value="{{ old('ten', $donVi->ten) }}"></div>
                    @endif
                    <div class="form-check form-switch mb-3">
                        <input type="hidden" name="con_quyet_toan" value="0">
                        <input class="form-check-input" type="checkbox" role="switch" name="con_quyet_toan" value="1" id="con-qt" @checked(old('con_quyet_toan', $donVi->con_quyet_toan))>
                        <label class="form-check-label" for="con-qt">Còn quyết toán (tạo được phiếu mới)</label>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-5"><label class="form-label small fw-semibold">% thi</label><input name="ty_le_thi" class="form-control form-control-sm" value="{{ old('ty_le_thi', $donVi->ty_le_thi === null ? '' : DinhDang::tyLe($donVi->ty_le_thi, false)) }}" placeholder="vd 5"></div>
                        <div class="col-7"><label class="form-label small fw-semibold">Lý do đổi % thi</label><input name="ly_do_ty_le" class="form-control form-control-sm" value="{{ old('ly_do_ty_le') }}" placeholder="bắt buộc nếu đổi %"></div>
                        <div class="col-7"><label class="form-label small fw-semibold">Số HĐ thi</label><input name="so_hop_dong_thi" class="form-control form-control-sm" value="{{ old('so_hop_dong_thi', $donVi->so_hop_dong_thi) }}"></div>
                        <div class="col-5"><label class="form-label small fw-semibold">Năm HĐ</label><input name="nam_hop_dong_thi" class="form-control form-control-sm" value="{{ old('nam_hop_dong_thi', $donVi->nam_hop_dong_thi) }}"></div>
                    </div>
                    <hr>
                    <div class="mb-2"><label class="form-label small fw-semibold">Mã số thuế</label><input name="ma_so_thue" class="form-control form-control-sm" value="{{ old('ma_so_thue', $donVi->ma_so_thue) }}"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Ngân hàng</label><input name="ngan_hang" class="form-control form-control-sm" value="{{ old('ngan_hang', $donVi->ngan_hang) }}"></div>
                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label small fw-semibold">Số tài khoản</label><input name="so_tai_khoan" class="form-control form-control-sm" value="{{ old('so_tai_khoan', $donVi->so_tai_khoan) }}"></div>
                        <div class="col-6"><label class="form-label small fw-semibold">Chủ tài khoản</label><input name="chu_tai_khoan" class="form-control form-control-sm" value="{{ old('chu_tai_khoan', $donVi->chu_tai_khoan) }}"></div>
                    </div>
                    <button class="btn btn-primary btn-sm w-100"><i class="bi bi-save me-1"></i>Lưu</button>
                </form>
            @else
                <div class="card-body small">
                    <dl class="row mb-0">
                        <dt class="col-5">% thi</dt><dd class="col-7">{{ $donVi->ty_le_thi === null ? '—' : DinhDang::tyLe($donVi->ty_le_thi) }}
                            <button class="btn btn-link btn-sm p-0 ms-1" data-bs-toggle="modal" data-bs-target="#hop-de-nghi" data-loai="sua_ty_le_thi" data-ty-le="{{ (int) $donVi->ty_le_thi }}">đề nghị sửa</button></dd>
                        <dt class="col-5">HĐ thi</dt><dd class="col-7">{{ trim($donVi->so_hop_dong_thi.' '.$donVi->nam_hop_dong_thi) ?: '—' }}</dd>
                        <dt class="col-5">Mã số thuế</dt><dd class="col-7">{{ $donVi->ma_so_thue ?: '—' }}</dd>
                        <dt class="col-5">Ngân hàng</dt><dd class="col-7">{{ $donVi->ngan_hang ?: '—' }}</dd>
                        <dt class="col-5">Tài khoản</dt><dd class="col-7">{{ $donVi->so_tai_khoan ?: '—' }} {{ $donVi->chu_tai_khoan }}</dd>
                    </dl>
                    <button class="btn btn-sm btn-outline-primary mt-2" data-bs-toggle="modal" data-bs-target="#hop-de-nghi" data-loai="them_lop" data-ty-le="0" data-them-lop="1"><i class="bi bi-plus-lg me-1"></i>Đề nghị thêm lớp</button>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-clock-history me-1"></i>Lịch sử thay đổi %</h2></div>
            <ul class="list-group list-group-flush small">
                @forelse ($lichSu as $ls)
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between"><b>{{ $ls->loai === 'thi' ? '% thi' : $ls->ma_lop }}</b><span class="text-body-secondary">{{ $ls->created_at->format('d/m/Y H:i') }}</span></div>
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

@if ($admin)
    @include('danh-muc.partials.hop-sua-phan-cong')
    <script>
    (function () {
        const f = document.getElementById('form-sao-chep'); if (!f) return;
        const hop = () => [...document.querySelectorAll('.chon-lop:checked')];
        function capNhat() {
            const c = hop(); f.classList.toggle('d-none', c.length === 0); f.querySelector('.so-chon').textContent = c.length;
            f.querySelectorAll('input[name="ma_lop[]"]').forEach(i => i.remove());
            c.forEach(x => { const i = document.createElement('input'); i.type = 'hidden'; i.name = 'ma_lop[]'; i.value = x.value; f.appendChild(i); });
        }
        document.querySelectorAll('.chon-lop').forEach(x => x.addEventListener('change', capNhat));
        document.getElementById('chon-het').addEventListener('change', e => { document.querySelectorAll('#bang-lop tbody tr:not(.d-none) .chon-lop').forEach(x => x.checked = e.target.checked); capNhat(); });
    })();
    </script>
@else
    @include('quyet-toan.partials.hop-de-nghi', ['donViId' => $donVi->id, 'phieuId' => null])
@endif
@endsection
