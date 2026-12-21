@extends('layouts.app')
@section('title', 'Tìm sinh viên')
@section('duong_dan')
    <li>Tra cứu</li>
    <li class="active">Sinh viên</li>
@endsection
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-7 col-xl-6">
        <div class="card mt-lg-4">
            <div class="card-body p-4 text-center">
                <div class="bieu-tuong-lon mb-3"><i class="bi bi-person-vcard"></i></div>
                <div class="h4 fw-bold">Tìm sinh viên</div>
                <p class="text-body-secondary small">Nhập mã số sinh viên để xem thông tin, các hóa đơn học phí và môn đăng ký.
                    @unless (auth()->user()->laNoiBo()) Anh/chị chỉ xem được sinh viên thuộc lớp của đơn vị mình.@endunless</p>
                <form method="GET" class="input-group input-group-lg mt-3">
                    <input name="mssv" class="form-control text-uppercase" placeholder="VD: 2154010001" autofocus required pattern="[A-Za-z0-9]{4,20}">
                    <button class="btn btn-primary" data-chu-dang-xu-ly="Đang tìm…"><i class="bi bi-search"></i> Tìm</button>
                </form>
            </div>
            @if ($ganDay)
                <div class="card-footer">
                    <div class="small text-body-secondary mb-1">Xem gần đây</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($ganDay as $g)<a href="{{ route('sinh-vien.show', $g['mssv']) }}" class="btn btn-sm btn-light border">{{ $g['mssv'] }} <span class="text-body-secondary">{{ $g['ten'] }}</span></a>@endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
