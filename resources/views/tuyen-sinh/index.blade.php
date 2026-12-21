@extends('layouts.app')
@use('App\Support\DinhDang')

@section('title', 'Quyết toán tuyển sinh')
@section('tieu_de', 'Quyết toán tiền tuyển sinh')
@section('tieu_de_phu', 'cho đơn vị liên kết')
@section('duong_dan')
    <li class="active">Quyết toán tuyển sinh</li>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title">Danh sách bảng thanh toán</h3>
        <div class="card-tools">
            <a href="{{ route('tuyen-sinh.file-mau') }}" class="btn btn-default btn-sm">
                <i class="bi bi-download"></i> Tải file mẫu danh sách SV
            </a>
            <a href="{{ route('tuyen-sinh.create') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-lg"></i> Tạo bảng thanh toán mới
            </a>
        </div>
    </div>

    <div class="card-body">
        <form method="GET" class="d-flex flex-wrap align-items-center gap-2 nhom-ngang" style="margin-bottom:10px">
            <label for="loc-trang-thai" class="fw-bold">Trạng thái:</label>
            <select id="loc-trang-thai" name="trang_thai" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">-- Tất cả --</option>
                @foreach ($trangThai as $t)
                    <option value="{{ $t->value }}" @selected(request('trang_thai') === $t->value)>{{ $t->nhan() }}</option>
                @endforeach
            </select>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-hover bang-ds">
                <thead>
                <tr>
                    <th class="text-center">Số</th>
                    <th>Đơn vị liên kết</th>
                    <th>Khóa tuyển sinh</th>
                    <th class="text-center">Số SV</th>
                    <th class="text-end">Tổng học phí HK đầu</th>
                    <th class="text-end">Mức chi còn lại cho đơn vị (bảng 1)</th>
                    <th class="text-end">Tổng cộng bảng 2</th>
                    <th class="text-end">Thực nhận bảng 3</th>
                    <th class="text-center">Trạng thái</th>
                    <th class="text-center">Ngày lập</th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                @forelse ($ds as $tt)
                    @php $kq = $tt->ketQuaTinhToan(); @endphp
                    <tr>
                        <td class="text-center">{{ $tt->id }}</td>
                        <td>{{ $tt->ten_dvlk }}<br><small class="text-muted">Mã: {{ $tt->ma_dvlk }}</small></td>
                        <td>{{ $tt->khoa_tuyen_sinh }}</td>
                        <td class="text-center">{{ $tt->tong_so_sinh_vien }}</td>
                        <td class="text-end">{{ DinhDang::tien($tt->tong_hoc_phi) }}</td>
                        <td class="text-end">{{ DinhDang::tien($kq['bang1']['muc_chi_con_lai']) }}</td>
                        <td class="text-end">{{ DinhDang::tien($kq['bang2']['tong_cong']) }}</td>
                        <td class="text-end">{{ $tt->co_bang_bo_sung ? DinhDang::tien($kq['bang3']['tong_thuc_nhan']) : '—' }}</td>
                        <td class="text-center"><span class="label {{ $tt->trang_thai->mauNhan() }}">{{ $tt->trang_thai->nhan() }}</span></td>
                        <td class="text-center">{{ $tt->ngay_lap->format('d/m/Y') }}</td>
                        <td class="text-center">
                            <a href="{{ route('tuyen-sinh.show', $tt) }}" class="btn btn-xs btn-info">
                                <i class="bi {{ $tt->trang_thai->choPhepSua() ? 'bi-pencil' : 'bi-eye' }}"></i>
                                {{ $tt->trang_thai->choPhepSua() ? 'Nhập / sửa' : 'Xem' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="11" class="text-center text-muted">Chưa có bảng thanh toán nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if ($ds->hasPages())
        <div class="card-footer clearfix">{{ $ds->links() }}</div>
    @endif
</div>
@endsection
