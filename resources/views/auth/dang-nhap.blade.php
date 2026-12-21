<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập · Theo dõi học phí</title>
    <link rel="stylesheet" href="{{ asset('vendor/source-sans-3/source-sans-3.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v=3">
</head>
<body class="dang-nhap-nen d-flex align-items-center justify-content-center p-3">
<div class="card dang-nhap-the shadow-lg">
    <div class="card-body p-4 p-md-5">
        <div class="text-center mb-4">
            <div class="d-inline-grid bg-primary-subtle text-primary rounded-4 mb-3" style="width:3.5rem;height:3.5rem;place-items:center"><i class="bi bi-mortarboard-fill fs-3"></i></div>
            <h1 class="h4 fw-bold mb-1">Theo dõi học phí</h1>
            <div class="text-body-secondary small">Trung tâm Đào tạo từ xa · Trường Đại học Mở TP.HCM</div>
        </div>
        <form method="POST" action="{{ route('login.post') }}" novalidate>
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold" for="email">Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="username" required autofocus>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="const o=document.getElementById('password');o.type=o.type==='password'?'text':'password'" aria-label="Hiện mật khẩu"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            @if (session('success'))<div class="alert alert-success py-2 small"><i class="bi bi-check-circle me-1"></i>{{ session('success') }}</div>@endif
            @if ($errors->any())
                <div class="alert alert-danger py-2 small"><i class="bi bi-exclamation-circle me-1"></i>{{ $errors->first() }}</div>
            @endif
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="ghi_nho" id="ghi_nho" value="1">
                    <label class="form-check-label" for="ghi_nho">Ghi nhớ đăng nhập</label>
                </div>
                <a href="{{ route('password.request') }}" class="small text-decoration-none">Quên mật khẩu?</a>
            </div>
            <button class="btn btn-primary w-100 py-2 fw-semibold" onclick="this.disabled=true;this.innerHTML='<span class=\'spinner-border spinner-border-sm me-1\'></span>Đang đăng nhập…';this.form.submit()">Đăng nhập</button>
        </form>
    </div>
</div>
</body>
</html>
