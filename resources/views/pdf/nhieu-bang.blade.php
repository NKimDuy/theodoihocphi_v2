@extends('pdf.khung', ['huong' => 'landscape'])
@php use App\Support\DinhDang; @endphp
@section('noi-dung')
@foreach ($cacBang as $bang)
<div class="trang">
    <div class="tieu-de">{{ mb_strtoupper($bang->tieuDe) }}</div>
    @foreach ($bang->dieuKien as $dk)<div class="dieu-kien">{{ $dk }}</div>@endforeach
    <table class="bang nho">
        <thead><tr><th style="width:4%">STT</th>@foreach ($bang->cot as $c)<th>{{ mb_strtoupper($c['nhan']) }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($bang->dong as $i => $d)
            <tr><td class="giua">{{ $i + 1 }}</td>@foreach ($bang->cot as $k => $c)@php $kieu = $c['kieu'] ?? 'chu'; $gt = $d[$k] ?? ''; @endphp<td class="{{ in_array($kieu, ['tien', 'so'], true) ? 'phai' : '' }}">{{ $kieu === 'tien' ? DinhDang::tien((int) $gt) : ($kieu === 'ty_le' ? DinhDang::tyLe((int) $gt) : $gt) }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($bang->cot) + 1 }}" class="giua">Không có dữ liệu</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endforeach
@endsection
