<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Theo dõi học phí</title>
    <link rel="stylesheet" href="{{ asset('vendor/source-sans-3/source-sans-3.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
</head>
<body class="dang-nhap-nen d-flex align-items-center justify-content-center p-3">
<div class="card dang-nhap-the shadow-lg">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="d-inline-grid bg-primary-subtle text-primary rounded-4 mb-3" style="width:3.5rem;height:3.5rem;place-items:center"><i class="bi @yield('icon', 'bi-mortarboard-fill') fs-3"></i></div>
            <h1 class="h4 fw-bold mb-1">@yield('title')</h1>
            <div class="text-body-secondary small">@yield('phu', 'Trung tâm Đào tạo từ xa · Trường Đại học Mở TP.HCM')</div>
        </div>
        @if (session('success'))<div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>@endif
        @if ($errors->any())<div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>@endif
        @yield('content')
    </div>
</div>
</body>
</html>
