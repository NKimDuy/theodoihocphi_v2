@extends('layouts.khach')
@section('title', 'Đặt mật khẩu mới')
@section('icon', 'bi-shield-lock')
@section('phu', 'Ít nhất 8 ký tự, có cả chữ và số.')
@section('content')
<form method="POST" action="{{ route('password.update') }}">@csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3"><label class="form-label fw-semibold">Email</label><input type="email" name="email" value="{{ old('email', $email) }}" class="form-control" required></div>
    <div class="mb-3"><label class="form-label fw-semibold">Mật khẩu mới</label><input type="password" name="password" class="form-control" autocomplete="new-password" required></div>
    <div class="mb-3"><label class="form-label fw-semibold">Nhập lại mật khẩu</label><input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required></div>
    <button class="btn btn-primary w-100 py-2 fw-semibold">Lưu mật khẩu</button>
</form>
@endsection
