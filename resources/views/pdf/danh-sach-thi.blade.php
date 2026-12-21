@extends('pdf.khung', ['huong' => 'landscape'])
@php use App\Support\DinhDang; use App\Support\SoThanhChu; [$nh, $hk] = \App\Support\KyHoc::tachNhhk($phieu->nhhk); @endphp
@section('noi-dung')
    @include('pdf.dau-trang')
    <div class="tieu-de" style="margin-top:12px">
        DANH SÁCH SINH VIÊN ĐĂNG KÝ DỰ THI<br>
        TẠI {{ mb_strtoupper($phieu->ten_don_vi) }}<br>
        HÌNH THỨC {{ mb_strtoupper($phieu->he->nhanHinhThuc()) }}<br>
        (HỌC KỲ {{ $hk }} NĂM HỌC {{ $nh }})
    </div>
    <table class="bang nho">
        <thead><tr><th style="width:4%">STT</th><th style="width:11%">MÃ SỐ SV</th><th style="width:13%">HỌ LÓT</th><th style="width:7%">TÊN</th><th style="width:20%">TÊN LỚP</th><th style="width:18%">TÊN MÔN HỌC</th><th style="width:8%">MÃ MÔN</th><th style="width:9%">HỌC PHÍ</th><th style="width:10%">NGÀY ĐÓNG</th><th>GHI CHÚ</th></tr></thead>
        <tbody>
        @foreach ($chiTiet as $i => $d)
            <tr><td class="giua">{{ $i + 1 }}</td><td class="giua">{{ $d->ma_sv }}</td><td>{{ $d->ho_lot }}</td><td>{{ $d->ten }}</td><td>{{ $d->ten_lop_sv }}</td><td>{{ $d->ten_mh }}</td><td class="giua">{{ $d->ma_mh }}</td><td class="phai">{{ DinhDang::tien($d->phai_thu) }}</td><td class="giua">{{ $d->ngay_dong?->format('d/m/Y') }}</td><td></td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><td colspan="7" class="giua">TỔNG CỘNG</td><td class="phai">{{ DinhDang::tien($phieu->tong_tien_sv) }}</td><td colspan="2"></td></tr></tfoot>
    </table>
    <div class="bang-chu"><b>Số tiền bằng chữ:</b> <i>{{ SoThanhChu::doc($phieu->tong_tien_sv) }} đồng</i>.</div>
    <div class="ngay-thang" style="margin:4px 0">Thành phố Hồ Chí Minh, ngày&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; tháng&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; năm&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</div>
    <table class="ky">
        <tr>@foreach ($nguoiKy as $k)<td>{!! nl2br(e($k['chuc_vu'])) !!}</td>@endforeach</tr>
        <tr>@foreach ($nguoiKy as $k)<td class="ten">{{ $k['ho_ten'] }}</td>@endforeach</tr>
    </table>
@endsection
