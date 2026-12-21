@extends('layouts.app')
@section('title', 'Đổi mật khẩu')
@section('content')
<div class="row justify-content-center">
    <div class="col-lg-5 col-md-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title mb-0"><i class="bi bi-key me-2"></i>Đổi mật khẩu</h3></div>
            <form method="POST" action="{{ route('mat-khau.doi') }}" class="card-body">
                @csrf
                @if (auth()->user()->password)
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="mat_khau_hien_tai" class="form-control @error('mat_khau_hien_tai') is-invalid @enderror" required autocomplete="current-password">
                        @error('mat_khau_hien_tai')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label">Mật khẩu mới</label>
                    <input type="password" name="mat_khau_moi" class="form-control @error('mat_khau_moi') is-invalid @enderror" required autocomplete="new-password">
                    <div class="form-text">Ít nhất 8 ký tự, có cả chữ và số.</div>
                    @error('mat_khau_moi')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label">Nhập lại mật khẩu mới</label>
                    <input type="password" name="mat_khau_moi_confirmation" class="form-control" required autocomplete="new-password">
                </div>
                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Lưu mật khẩu</button>
            </form>
        </div>
    </div>
</div>
@endsection
