@extends('layouts.app')

@section('title', 'Tạo bảng thanh toán')
@section('tieu_de', 'Tạo bảng thanh toán tiền tuyển sinh')
@section('duong_dan')
    <li><a href="{{ route('tuyen-sinh.index') }}">Quyết toán tuyển sinh</a></li>
    <li class="active">Tạo mới</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-7">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Bước 1: Chọn đơn vị và tải lên danh sách sinh viên</h3>
            </div>

            <form method="POST" action="{{ route('tuyen-sinh.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    @if ($loiApi)
                        <div class="alert alert-danger"><i class="bi bi-plug"></i> Không lấy được danh sách đơn vị liên kết: {{ $loiApi }}</div>
                    @endif

                    <div class="mb-3 @error('ma_dvlk') has-error @enderror">
                        <label for="ma_dvlk" class="form-label">Đơn vị liên kết <span class="text-red">*</span></label>
                        <select id="ma_dvlk" name="ma_dvlk" class="form-select chon-tim" required>
                            <option value="">-- Chọn đơn vị liên kết --</option>
                            @foreach ($donVi as $dv)
                                <option value="{{ $dv['maDp'] }}" @selected(old('ma_dvlk') === $dv['maDp'])>{{ $dv['tenDp'] }} ({{ $dv['maDp'] }})</option>
                            @endforeach
                        </select>
                        <p class="form-text">Danh sách lấy từ API của Trường @if (config('services.ou_api.gia_lap')) <b class="text-orange">(đang dùng dữ liệu GIẢ LẬP cho demo)</b>@endif.</p>
                    </div>

                    <div class="mb-3 @error('file_danh_sach') has-error @enderror">
                        <label for="file_danh_sach" class="form-label">File danh sách sinh viên (.xlsx) <span class="text-red">*</span></label>
                        <input type="file" id="file_danh_sach" name="file_danh_sach" accept=".xlsx" class="form-control" required>
                        <p class="form-text">Dùng đúng file mẫu của hệ thống, tối đa 5 MB.</p>
                    </div>
                </div>
                <div class="card-footer">
                    <a href="{{ route('tuyen-sinh.index') }}" class="btn btn-default">Quay lại</a>
                    <button type="submit" class="btn btn-primary float-end"><i class="bi bi-upload"></i> Kiểm tra và tạo bảng</button>
                </div>
            </form>
        </div>

        @include('tuyen-sinh.partials.ket-qua-import')
    </div>

    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-info-circle"></i> Hướng dẫn</h3></div>
            <div class="card-body">
                <ol class="huong-dan">
                    <li><a href="{{ route('tuyen-sinh.file-mau') }}"><i class="bi bi-download"></i> Tải file mẫu</a> và điền danh sách sinh viên (xem sheet "HuongDan" trong file).</li>
                    <li>Chọn đơn vị liên kết, chọn file đã điền rồi bấm <b>Kiểm tra và tạo bảng</b>.</li>
                    <li>Hệ thống kiểm tra: đúng mẫu, thiếu dữ liệu, học phí không phải số, MSSV trùng trong file, và MSSV đã được thanh toán ở bảng khác. Có lỗi thì <b>không lưu gì</b>, sửa file rồi tải lên lại.</li>
                    <li>Không lỗi: hệ thống tạo bộ bảng thanh toán và chuyển sang màn hình nhập bảng 1, 2, 3.</li>
                </ol>
                <p class="text-muted"><i class="bi bi-info-lg"></i> Bản demo: mặc định mọi sinh viên trong file đã đóng học phí (chưa đối chiếu học phí qua API).</p>
            </div>
        </div>
    </div>
</div>
@endsection
