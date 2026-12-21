@extends('layouts.app')
@section('title', 'Đơn vị liên kết')
@section('duong_dan')
    <li>Danh mục</li>
    <li class="active">Đơn vị liên kết</li>
@endsection
@php use App\Support\DinhDang; $admin = auth()->user()->laAdmin(); @endphp
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <div class="ms-auto d-flex flex-wrap gap-2">
        <x-nut-xuat-ds />
        @if ($admin)
            <form method="POST" action="{{ route('danh-muc.don-vi.dong-bo') }}">@csrf
                <button class="btn btn-sm btn-outline-primary" data-chu-dang-xu-ly="Đang đồng bộ…"><i class="bi bi-arrow-repeat me-1"></i>Đồng bộ từ API</button></form>
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#hop-them-don-vi"><i class="bi bi-plus-lg me-1"></i>Thêm đơn vị</button>
        @endif
    </div>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    @foreach (['' => ['Tất cả', $dem['tat_ca']], 'con' => ['Còn quyết toán', $dem['con']], 'ngung' => ['Ngừng quyết toán', $dem['ngung']]] as $k => [$nhan, $so])
        <li class="nav-item"><a class="nav-link {{ (string) request('trang_thai') === $k ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['trang_thai' => $k ?: null, 'page' => null]) }}">{{ $nhan }} <span class="badge text-bg-light border ms-1">{{ $so }}</span></a></li>
    @endforeach
</ul>

<div class="card">
    <div class="card-header">
        <form method="GET" class="d-flex gap-2">
            @if (request('trang_thai'))<input type="hidden" name="trang_thai" value="{{ request('trang_thai') }}">@endif
            <input type="search" name="tim" value="{{ request('tim') }}" class="form-control form-control-sm" style="max-width:280px" placeholder="Tìm mã hoặc tên đơn vị…">
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Mã</th><th>Tên đơn vị</th><th class="so">Số lớp</th><th class="so">% thi</th><th>Trạng thái</th><th class="an-tren-dt">Nguồn</th></tr></thead>
            <tbody>
            @forelse ($donVi as $d)
                <tr style="cursor:pointer" onclick="location.href='{{ route('danh-muc.don-vi.show', $d) }}'">
                    <td><a href="{{ route('danh-muc.don-vi.show', $d) }}" class="fw-bold text-decoration-none">{{ $d->ma }}</a></td>
                    <td>{{ $d->ten }}</td>
                    <td class="so">{{ $d->danh_sach_lop_count }}</td>
                    <td class="so">{{ $d->ty_le_thi === null ? '—' : DinhDang::tyLe($d->ty_le_thi) }}</td>
                    <td>@if ($d->con_quyet_toan)<span class="badge text-bg-success-subtle text-success-emphasis border border-success-subtle">Còn quyết toán</span>@else<span class="badge text-bg-secondary-subtle text-secondary-emphasis border">Ngừng</span>@endif</td>
                    <td class="an-tren-dt small text-body-secondary">{{ $d->nguon === 'api' ? 'API' : 'Admin thêm' }}</td>
                </tr>
            @empty
                <tr><td colspan="6"><x-trong icon="bi-building" chu="Chưa có đơn vị. Admin bấm 'Đồng bộ từ API'." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($donVi->hasPages())<div class="card-footer">{{ $donVi->links() }}</div>@endif
</div>

@if ($admin)
<div class="modal fade" id="hop-them-don-vi" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content border-0 shadow" method="POST" action="{{ route('danh-muc.don-vi.store') }}">@csrf
            <div class="modal-header"><h5 class="modal-title">Thêm đơn vị</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small text-body-secondary">Chỉ dùng khi API chưa có đơn vị này. Đơn vị có trên API thì bấm "Đồng bộ từ API".</p>
                <div class="mb-3"><label class="form-label fw-semibold">Mã đơn vị</label><input name="ma" class="form-control text-uppercase" maxlength="10" required></div>
                <div><label class="form-label fw-semibold">Tên đơn vị</label><input name="ten" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Hủy</button><button class="btn btn-primary">Thêm</button></div>
        </form>
    </div>
</div>
@endif
@endsection
