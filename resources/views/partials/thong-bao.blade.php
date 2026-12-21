{{--
    Thông báo sau mỗi thao tác (flash session), hiện ngay đầu nội dung như hệ thống cũ.
    Nhận cả khóa mới (success / error / warning) lẫn khóa của phần tuyển sinh (thanh_cong / loi / canh_bao_import).
--}}
@foreach (['success' => ['success', 'bi-check-circle-fill'], 'thanh_cong' => ['success', 'bi-check-circle-fill'],
           'error' => ['danger', 'bi-x-octagon-fill'], 'loi' => ['danger', 'bi-x-octagon-fill'],
           'warning' => ['warning', 'bi-exclamation-triangle-fill']] as $khoa => [$mau, $icon])
    @if (session($khoa))
        <div class="alert alert-{{ $mau }} alert-dismissible">
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
            <i class="bi {{ $icon }} me-1"></i> {{ session($khoa) }}
        </div>
    @endif
@endforeach

@if (! empty(session('canh_bao_import')))
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> <b>Lưu ý khi đọc file:</b>
        <ul class="mb-0 mt-1">@foreach (session('canh_bao_import') as $cb)<li>{{ $cb }}</li>@endforeach</ul>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        <i class="bi bi-x-octagon-fill me-1"></i> <b>Dữ liệu chưa hợp lệ:</b>
        <ul class="mb-0 mt-1">@foreach ($errors->all() as $loi)<li>{{ $loi }}</li>@endforeach</ul>
    </div>
@endif
