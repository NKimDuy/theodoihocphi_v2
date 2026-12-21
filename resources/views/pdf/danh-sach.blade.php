@extends('pdf.khung', ['huong' => count($bang->cot) > 6 ? 'landscape' : 'portrait'])
@php use App\Support\DinhDang; @endphp
@section('noi-dung')
    @include('pdf.dau-trang')
    <div class="tieu-de" style="margin-top:14px">{!! nl2br(e(mb_strtoupper($bang->tieuDe))) !!}</div>
    @foreach ($bang->dieuKien as $dk)<div class="dieu-kien">{{ $dk }}</div>@endforeach
    <table class="bang nho" style="margin-top:8px">
        <thead><tr><th style="width:5%">STT</th>@foreach ($bang->cot as $c)<th>{{ mb_strtoupper($c['nhan']) }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse ($bang->dong as $i => $d)
            <tr><td class="giua">{{ $i + 1 }}</td>
                @foreach ($bang->cot as $k => $c)
                    @php $kieu = $c['kieu'] ?? 'chu'; $gt = $d[$k] ?? ''; @endphp
                    <td class="{{ in_array($kieu, ['tien', 'so'], true) ? 'phai' : (in_array($kieu, ['ty_le', 'ngay'], true) ? 'giua' : '') }}">{{ $kieu === 'tien' ? DinhDang::tien((int) $gt) : ($kieu === 'ty_le' ? DinhDang::tyLe((int) $gt) : $gt) }}</td>
                @endforeach
            </tr>
        @empty
            <tr><td colspan="{{ count($bang->cot) + 1 }}" class="giua">Không có dữ liệu</td></tr>
        @endforelse
        </tbody>
        @if ($bang->tongCong && $bang->dong)
            <tfoot><tr><td></td>@foreach ($bang->cot as $k => $c)<td class="phai">{{ ($c['kieu'] ?? '') === 'tien' ? DinhDang::tien(array_sum(array_map(fn ($d) => (int) ($d[$k] ?? 0), $bang->dong))) : ($loop->first ? 'Tổng cộng' : '') }}</td>@endforeach</tr></tfoot>
        @endif
    </table>
    <div class="nho" style="margin-top:8px;font-style:italic">Xuất lúc {{ now()->format('H:i d/m/Y') }} bởi {{ auth()->user()?->ho_ten }}.</div>
@endsection
