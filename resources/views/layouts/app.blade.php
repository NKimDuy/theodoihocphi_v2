{{--
    Khung chung của mọi trang sau khi đăng nhập.
    Nền: AdminLTE 4 + Bootstrap 5, nhưng tô lại cho giống giao diện cũ (AdminLTE 2, skin-blue):
    thanh trên xanh dương, menu trái xám đen, tiêu đề trang + đường dẫn "Trang chủ > …", khung trắng viền xanh.

    Mỗi trang có thể khai báo:
      @section('title', '...')          → chữ trên tab trình duyệt
      @section('tieu_de', '...')        → tiêu đề lớn đầu trang (không có thì dùng title)
      @section('tieu_de_phu', '...')    → dòng chữ nhỏ cạnh tiêu đề
      @section('duong_dan') <li>...</li> @endsection → các mục sau "Trang chủ" trên đường dẫn
--}}
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Trang chủ') | Theo dõi học phí</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="stylesheet" href="{{ asset('vendor/source-sans-3/source-sans-3.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/overlayscrollbars/overlayscrollbars.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/tom-select/tom-select.bootstrap5.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
    @if (request()->routeIs('tuyen-sinh.*'))
        <link rel="stylesheet" href="{{ asset('css/tuyen-sinh.css') }}?v=3">
    @endif
    @stack('head')
    @stack('styles')
</head>
<body class="layout-fixed sidebar-expand-lg giao-dien-cu">
<div class="app-wrapper">
    {{-- Thanh trên (màu xanh) --}}
    <nav class="app-header navbar navbar-expand">
        <div class="container-fluid px-0">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link nut-menu" data-lte-toggle="sidebar" href="#" role="button" aria-label="Ẩn/hiện menu"><i class="bi bi-list"></i></a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                @if (config('services.ou_api.gia_lap'))
                    <li class="nav-item me-2"><span class="badge nhan-gia-lap" title="Đang dùng dữ liệu giả lập, không gọi API thật">Giả lập API</span></li>
                @endif
                <li class="nav-item"><a class="nav-link" href="{{ route('huong-dan.index') }}" title="Hướng dẫn sử dụng"><i class="bi bi-question-circle"></i></a></li>
                <li class="nav-item dropdown user-menu">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" href="#">
                        <img src="{{ asset('img/ava_user.png') }}" class="anh-nguoi-dung" alt="">
                        <span class="d-none d-md-inline">{{ auth()->user()->ho_ten }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="the-nguoi-dung">
                            <img src="{{ asset('img/ava_user.png') }}" alt="">
                            <div class="ten">{{ auth()->user()->ho_ten }}</div>
                            <small>{{ auth()->user()->email }} · {{ auth()->user()->vai_tro->nhan() }}</small>
                        </li>
                        <li class="chan-nguoi-dung d-flex justify-content-between gap-2">
                            <a class="btn btn-default btn-sm" href="{{ route('mat-khau.form') }}"><i class="bi bi-key me-1"></i>Đổi mật khẩu</a>
                            <form method="POST" action="{{ route('logout') }}" data-khong-khoa>@csrf
                                <button class="btn btn-default btn-sm"><i class="bi bi-box-arrow-right me-1"></i>Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>

    @include('partials.menu')

    <main class="app-main">
        {{-- Tiêu đề trang + đường dẫn, giống hệ thống cũ --}}
        <section class="content-header">
            <h1>
                @hasSection('tieu_de') @yield('tieu_de') @else @yield('title', 'Trang chủ') @endif
                @hasSection('tieu_de_phu') <small>@yield('tieu_de_phu')</small> @endif
            </h1>
            <ol class="duong-dan">
                <li><a href="{{ route('trang-chu') }}"><i class="bi bi-house-door-fill"></i> Trang chủ</a></li>
                @hasSection('duong_dan')
                    @yield('duong_dan')
                @elseif (! request()->routeIs('trang-chu'))
                    <li class="active">@hasSection('tieu_de') @yield('tieu_de') @else @yield('title') @endif</li>
                @endif
            </ol>
        </section>

        <section class="content">
            {{-- Thanh "Đang xem" chỉ hiện ở các trang làm việc theo đơn vị / học kỳ --}}
            @unless (request()->routeIs('tuyen-sinh.*', 'admin.*', 'huong-dan.*', 'mat-khau.*', 'danh-muc.*', 'yeu-cau.*'))
                @include('partials.thanh-dang-xem')
            @endunless
            @if (session('dang_dang_nhap_thay'))
                <div class="alert alert-warning d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <span><i class="bi bi-person-badge me-1"></i> Đang xem hệ thống với tư cách <b>{{ auth()->user()->ho_ten }}</b>.</span>
                    <form method="POST" action="{{ route('admin.nguoi-dung.thoi-dang-nhap-thay') }}">@csrf<button class="btn btn-sm btn-warning">Trở về tài khoản admin</button></form>
                </div>
            @endif
            @include('partials.thong-bao')
            @include('partials.loi-nghiep-vu')
            @yield('content')
        </section>
    </main>

    <footer class="app-footer">
        <span class="float-end d-none d-sm-inline">Trường Đại học Mở TP.HCM</span>
        <strong>Trung tâm Đào tạo từ xa</strong> - Hệ thống theo dõi học phí
    </footer>
</div>

@include('partials.hop-thoai')

<script src="{{ asset('vendor/overlayscrollbars/overlayscrollbars.browser.es6.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/adminlte.min.js') }}"></script>
<script src="{{ asset('vendor/tom-select/tom-select.complete.min.js') }}"></script>
<script src="{{ asset('js/app.js') }}?v=3"></script>
@if (request()->routeIs('tuyen-sinh.*'))
    {{-- Phần tuyển sinh tính số trên trang bằng jQuery (public/js/tuyen-sinh.js) --}}
    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
@endif
@stack('scripts')
</body>
</html>
