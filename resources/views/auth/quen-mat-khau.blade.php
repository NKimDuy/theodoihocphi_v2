@extends('layouts.khach')
@section('title', 'Quên mật khẩu')
@section('icon', 'bi-key')
@section('phu', 'Nhập email đăng nhập, hệ thống sẽ gửi link đặt mật khẩu mới.')
@section('content')
<form method="POST" action="{{ route('password.email') }}">@csrf
    <label class="form-label fw-semibold" for="email">Email</label>
    <div class="input-group mb-3"><span class="input-group-text"><i class="bi bi-envelope"></i></span>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required autofocus></div>
    <button class="btn btn-primary w-100 py-2 fw-semibold">Gửi link đặt mật khẩu</button>
</form>
<div class="text-center mt-3"><a href="{{ route('login') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> Về đăng nhập</a></div>
@endsection
