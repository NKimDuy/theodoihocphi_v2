{{--
    Khung giao diện chung: AdminLTE 2.4.15 trên Bootstrap 3.4.1, skin-blue, sidebar-mini
    (giữ đúng giao diện của hệ thống theo dõi học phí cũ).
    Thư viện đặt sẵn trong public/vendor, không phụ thuộc CDN.
--}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Theo dõi học phí') | TT.ĐTTX</title>

    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/font-awesome/css/font-awesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/AdminLTE.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/css/skin-blue.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/tuyen-sinh.css') }}">
    @stack('styles')
</head>
<body class="hold-transition skin-blue sidebar-mini">
<div class="wrapper">

    <header class="main-header">
        <a href="{{ route('tuyen-sinh.index') }}" class="logo">
            <span class="logo-mini"><b>HP</b></span>
            <span class="logo-lg"><b>Theo dõi</b> học phí</span>
        </a>
        <nav class="navbar navbar-static-top">
            <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
                <span class="sr-only">Ẩn/hiện menu</span>
            </a>
            <div class="navbar-custom-menu">
                <ul class="nav navbar-nav">
                    <li class="dropdown user user-menu">
                        <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                            <i class="fa fa-user-circle"></i>
                            <span class="hidden-xs">{{ auth()->user()->name }}</span>
                        </a>
                        <ul class="dropdown-menu">
                            <li class="user-footer">
                                <div class="pull-left" style="padding-top:7px">{{ auth()->user()->email }}</div>
                                <div class="pull-right">
                                    <form method="POST" action="{{ route('logout') }}">
                                        @csrf
                                        <button type="submit" class="btn btn-default btn-flat">Đăng xuất</button>
                                    </form>
                                </div>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <aside class="main-sidebar">
        <section class="sidebar">
            <div class="user-panel">
                <div class="pull-left image">
                    <img src="{{ asset('vendor/adminlte/img/ava_user.png') }}" class="img-circle" alt="Ảnh người dùng">
                </div>
                <div class="pull-left info">
                    <p>{{ auth()->user()->name }}</p>
                    <a href="#"><i class="fa fa-circle text-success"></i> Đang trực tuyến</a>
                </div>
            </div>
            <ul class="sidebar-menu" data-widget="tree">
                <li class="header">CHỨC NĂNG</li>
                <li class="{{ request()->routeIs('tuyen-sinh.*') ? 'active' : '' }}">
                    <a href="{{ route('tuyen-sinh.index') }}">
                        <i class="fa fa-graduation-cap"></i> <span>Quyết toán tuyển sinh</span>
                    </a>
                </li>
            </ul>
        </section>
    </aside>

    <div class="content-wrapper">
        <section class="content-header">
            <h1>@yield('tieu_de') <small>@yield('tieu_de_phu')</small></h1>
            <ol class="breadcrumb">
                <li><a href="{{ route('tuyen-sinh.index') }}"><i class="fa fa-home"></i> Trang chủ</a></li>
                @yield('duong_dan')
            </ol>
        </section>

        <section class="content">
            @include('partials.thong-bao')
            @yield('content')
        </section>
    </div>

    <footer class="main-footer">
        <div class="pull-right hidden-xs">Trường Đại học Mở TP.HCM</div>
        <strong>Trung tâm Đào tạo từ xa</strong> - Hệ thống theo dõi học phí
    </footer>
</div>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('vendor/bootstrap/js/bootstrap.min.js') }}"></script>
<script src="{{ asset('vendor/select2/js/select2.full.min.js') }}"></script>
<script src="{{ asset('vendor/adminlte/js/adminlte.min.js') }}"></script>
@stack('scripts')
</body>
</html>
