@extends('layouts.app')
@section('title', 'Bảng quyền')
@section('tieu_de_phu', 'ai được làm gì')
@section('duong_dan')
    <li>Quản trị</li>
    <li class="active">Bảng quyền</li>
@endsection
@php use App\Enums\QuyenThem;
$hang = [
    ['Tạo, tính lại, xóa phiếu Nháp; gửi ĐVLK; thu hồi; xác nhận đã chi', true, true, false],
    ['Thêm khoản chi bổ sung', true, true, false],
    ['Sửa / xóa khoản chi bổ sung (ghi lý do)', true, false, false],
    ['Mở lại phiếu đã Hoàn tất', true, false, false],
    ['Xem phiếu của đơn vị mình (không thấy Nháp), đồng ý / yêu cầu điều chỉnh', true, true, true],
    ['Xuất PDF / Excel', true, true, true],
    ['Tra cứu đơn vị, xem sinh viên, đối chiếu tiền', true, true, 'đơn vị mình'],
    ['Xem tab Doanh thu', true, true, 'nếu có quyền thêm'],
    ['Thống kê', true, true, 'nếu có quyền thêm'],
    ['Xem danh mục đơn vị, lớp, %', true, true, false],
    ['Gửi đề nghị sửa % / thêm lớp', true, true, false],
    ['Sửa %, gán / sao chép lớp, duyệt đề nghị, đồng bộ API', true, false, false],
    ['Người dùng, kiểm tra API, nhật ký, cấu hình hệ thống', true, false, false],
]; @endphp
@section('content')
<div class="row g-3">
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold">Việc mỗi vai trò làm được</h2></div>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Việc</th><th class="text-center">Admin</th><th class="text-center">Kế toán</th><th class="text-center">ĐVLK</th></tr></thead>
                <tbody>
                @foreach ($hang as [$viec, $a, $k, $d])
                    <tr><td class="small">{{ $viec }}</td>
                        @foreach ([$a, $k, $d] as $o)<td class="text-center">@if ($o === true)<i class="bi bi-check-circle-fill text-success"></i>@elseif ($o === false)<i class="bi bi-dash text-body-tertiary"></i>@else<span class="small text-warning-emphasis">{{ $o }}</span>@endif</td>@endforeach</tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="card-footer small text-body-secondary">Admin làm được mọi việc của các vai trò khác; khi admin làm thay, lịch sử phiếu ghi rõ "thay ĐVLK".</div>
        </div>
    </div>
    <div class="col-xl-5">
        @foreach (QuyenThem::cases() as $q)
            <div class="card mb-3">
                <div class="card-header d-flex"><h2 class="card-title h6 mb-0 fw-bold">{{ $q->nhan() }}</h2><span class="badge text-bg-light border ms-auto">{{ ($coQuyen[$q->value] ?? collect())->count() }} người</span></div>
                <div class="card-body small">
                    @forelse ($coQuyen[$q->value] ?? [] as $x)
                        <a href="{{ route('admin.nguoi-dung.edit', $x->user_id) }}" class="badge text-bg-light border text-decoration-none me-1 mb-1">{{ $x->user->ho_ten }}</a>
                    @empty
                        <span class="text-body-secondary">Chưa ai.</span>
                    @endforelse
                </div>
            </div>
        @endforeach
        <a href="{{ route('admin.nguoi-dung.index', ['vai_tro' => 'dvlk']) }}" class="small">Cấp / thu quyền hàng loạt ở danh sách người dùng →</a>
    </div>
</div>
@endsection
