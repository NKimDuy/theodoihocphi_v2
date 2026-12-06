{{-- Thông báo sau mỗi thao tác (flash session) --}}
@if (session('thanh_cong'))
    <div class="alert alert-success alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fa fa-check"></i> {{ session('thanh_cong') }}
    </div>
@endif

@if (session('loi'))
    <div class="alert alert-danger alert-dismissible">
        <button type="button" class="close" data-dismiss="alert">&times;</button>
        <i class="icon fa fa-ban"></i> {{ session('loi') }}
    </div>
@endif

@if (! empty(session('canh_bao_import')))
    <div class="alert alert-warning">
        <i class="icon fa fa-warning"></i> <b>Lưu ý khi đọc file:</b>
        <ul>@foreach (session('canh_bao_import') as $cb)<li>{{ $cb }}</li>@endforeach</ul>
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <i class="icon fa fa-ban"></i> <b>Dữ liệu chưa hợp lệ:</b>
        <ul>@foreach ($errors->all() as $loi)<li>{{ $loi }}</li>@endforeach</ul>
    </div>
@endif
