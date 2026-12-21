@extends('layouts.app')
@section('title', 'Nhật ký')
@section('tieu_de_phu', 'đăng nhập, API, thao tác')
@section('duong_dan')
    <li>Quản trị</li>
    <li class="active">Nhật ký</li>
@endsection
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3"><span class="ms-auto"><x-nut-xuat-ds /></span></div>
<ul class="nav nav-pills mb-3 gap-1">
    @foreach (App\Http\Controllers\Admin\NhatKyController::LOAI as $k => $nhan)
        <li class="nav-item"><a class="nav-link {{ $loai === $k ? 'active' : '' }}" href="{{ route('admin.nhat-ky.index', ['loai' => $k, 'tu' => $tu, 'den' => $den]) }}">{{ $nhan }}</a></li>
    @endforeach
</ul>
<div class="card">
    <div class="card-header">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="hidden" name="loai" value="{{ $loai }}">
            <input type="date" name="tu" value="{{ $tu }}" class="form-control form-control-sm" style="width:auto"> <span class="small">đến</span>
            <input type="date" name="den" value="{{ $den }}" class="form-control form-control-sm" style="width:auto">
            <input type="search" name="tim" value="{{ request('tim') }}" class="form-control form-control-sm" style="max-width:220px" placeholder="{{ ['phieu' => 'Số phiếu, lý do…', 'ty_le' => 'Mã lớp / mã đơn vị', 'nguoi_dung' => 'Email', 'dang_nhap' => 'Email hoặc IP', 'api' => 'Tên API'][$loai] }}">
            @if (in_array($loai, ['dang_nhap', 'api'], true))
                <div class="form-check"><input class="form-check-input" type="checkbox" name="ket_qua" value="sai" id="chi-loi" @checked(request('ket_qua') === 'sai') onchange="this.form.submit()"><label class="form-check-label small" for="chi-loi">Chỉ lỗi / thất bại</label></div>
            @endif
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-funnel"></i> Lọc</button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover small align-middle mb-0">
            <thead><tr>@foreach ($cot as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($dong as $d)
                <tr class="{{ ! empty($d['loi']) ? 'table-danger' : '' }}">
                    @foreach (array_keys($cot) as $i => $k)
                        <td class="{{ in_array($k, ['luc', 'thoi_gian'], true) ? 'text-nowrap' : 'text-break' }}">@if ($i === 1 && ! empty($d['url']))<a href="{{ $d['url'] }}" class="text-decoration-none">{{ $d[$k] }}</a>@else{{ \Illuminate\Support\Str::limit((string) ($d[$k] ?? ''), 160) }}@endif</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($cot) }}"><x-trong icon="bi-journal" chu="Không có nhật ký trong khoảng này." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    @if ($trang->hasPages())<div class="card-footer">{{ $trang->links() }}</div>@endif
</div>
@endsection
