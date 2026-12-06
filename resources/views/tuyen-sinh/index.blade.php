@extends('layouts.adminlte')
@use('App\Support\DinhDang')

@section('title', 'Quyết toán tuyển sinh')
@section('tieu_de', 'Quyết toán tiền tuyển sinh')
@section('tieu_de_phu', 'cho đơn vị liên kết')
@section('duong_dan')
    <li class="active">Quyết toán tuyển sinh</li>
@endsection

@section('content')
<div class="box box-primary">
    <div class="box-header with-border">
        <h3 class="box-title">Danh sách bảng thanh toán</h3>
        <div class="box-tools">
            <a href="{{ route('tuyen-sinh.file-mau') }}" class="btn btn-default btn-sm">
                <i class="fa fa-download"></i> Tải file mẫu danh sách SV
            </a>
            <a href="{{ route('tuyen-sinh.create') }}" class="btn btn-primary btn-sm">
                <i class="fa fa-plus"></i> Tạo bảng thanh toán mới
            </a>
        </div>
    </div>

    <div class="box-body">
        <form method="GET" class="form-inline" style="margin-bottom:10px">
            <label for="loc-trang-thai">Trạng thái:</label>
            <select id="loc-trang-thai" name="trang_thai" class="form-control input-sm" onchange="this.form.submit()">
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
                    <th class="text-right">Tổng học phí HK đầu</th>
                    <th class="text-right">Mức chi còn lại cho đơn vị (bảng 1)</th>
                    <th class="text-right">Tổng cộng bảng 2</th>
                    <th class="text-right">Thực nhận bảng 3</th>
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
                        <td class="text-right">{{ DinhDang::tien($tt->tong_hoc_phi) }}</td>
                        <td class="text-right">{{ DinhDang::tien($kq['bang1']['muc_chi_con_lai']) }}</td>
                        <td class="text-right">{{ DinhDang::tien($kq['bang2']['tong_cong']) }}</td>
                        <td class="text-right">{{ $tt->co_bang_bo_sung ? DinhDang::tien($kq['bang3']['tong_thuc_nhan']) : '—' }}</td>
                        <td class="text-center"><span class="label {{ $tt->trang_thai->mauNhan() }}">{{ $tt->trang_thai->nhan() }}</span></td>
                        <td class="text-center">{{ $tt->ngay_lap->format('d/m/Y') }}</td>
                        <td class="text-center">
                            <a href="{{ route('tuyen-sinh.show', $tt) }}" class="btn btn-xs btn-info">
                                <i class="fa {{ $tt->trang_thai->choPhepSua() ? 'fa-pencil' : 'fa-eye' }}"></i>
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
        <div class="box-footer clearfix">{{ $ds->links('pagination::default') }}</div>
    @endif
</div>
@endsection
