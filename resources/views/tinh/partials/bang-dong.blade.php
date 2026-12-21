@php use App\Support\DinhDang; @endphp
<div class="table-responsive bang-cuon">
    <table class="table table-sm table-hover mb-0" id="{{ $id }}">
        <thead><tr>
            <th>MSSV</th><th>Họ lót</th><th>Tên</th><th>{{ $laThi ? 'Lớp SV' : 'Lớp tổ chức môn' }}</th><th>Môn</th><th>Nhóm</th>@if ($laThi)<th>Tổ thi</th>@endif<th>Ngày đóng</th><th>Số CT</th><th class="so">Học phí</th>@if (! empty($coTyLe))<th class="so">%</th>@endif
        </tr></thead>
        <tbody>
        @forelse ($dong as $d)
            <tr>
                <td><a href="{{ route('sinh-vien.show', $d['ma_sv']) }}" class="text-decoration-none">{{ $d['ma_sv'] }}</a></td>
                <td>{{ $d['ho_lot'] }}</td><td>{{ $d['ten'] }}</td>
                <td class="small">{{ $laThi ? $d['ma_lop_sv'] : $d['ma_lop'] }}@if (! $laThi && $d['ma_lop'] !== $d['ma_lop_sv'])<span class="text-body-secondary" data-bs-toggle="tooltip" title="Lớp của SV: {{ $d['ma_lop_sv'] }}"> <i class="bi bi-arrow-left-right"></i></span>@endif</td>
                <td class="small"><span class="fw-semibold">{{ $d['ma_mh'] }}</span> {{ \Illuminate\Support\Str::limit($d['ten_mh'], 32) }}</td>
                <td>{{ $d['nhom_to'] }}</td>@if ($laThi)<td class="small">{{ $d['to_thi'] }}</td>@endif
                <td class="small">{{ $d['ngay_dong'] ? \Carbon\Carbon::parse($d['ngay_dong'])->format('d/m/Y') : '' }}</td>
                <td class="small">{{ $d['so_ctu'] }}</td>
                <td class="so">{{ DinhDang::tien($d['phai_thu']) }}</td>@if (! empty($coTyLe))<td class="so">{{ DinhDang::tyLe($d['ty_le'] ?? 0) }}</td>@endif
            </tr>
        @empty
            <tr><td colspan="11"><x-trong /></td></tr>
        @endforelse
        </tbody>
    </table>
</div>
