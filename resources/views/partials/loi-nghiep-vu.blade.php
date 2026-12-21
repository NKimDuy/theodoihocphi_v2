@if (session('loi_chi_tiet'))
    @php $loi = session('loi_chi_tiet'); @endphp
    <div class="alert alert-danger">
        <div class="fw-semibold mb-2"><i class="bi bi-exclamation-octagon me-1"></i>{{ $loi['thong_bao'] }}</div>
        @if (! empty($loi['dong']))
            <div class="table-responsive bang-cuon" style="max-height: 300px">
                <table class="table table-sm table-bordered bg-white mb-0">
                    <thead><tr><th>MSSV</th><th>Họ tên</th><th>Môn</th><th>Nhóm</th><th>Hóa đơn</th><th class="so">Tiền</th><th>Trùng với</th></tr></thead>
                    <tbody>
                    @foreach ($loi['dong'] as $d)
                        <tr><td>{{ $d['ma_sv'] ?? '' }}</td><td>{{ trim(($d['ho_lot'] ?? '').' '.($d['ten'] ?? '')) }}</td><td>{{ $d['ma_mh'] ?? '' }}</td><td>{{ $d['nhom_to'] ?? '' }}</td><td>{{ $d['so_invoice'] ?? $d['id_invoice'] ?? '' }}</td><td class="so">{{ \App\Support\DinhDang::tien($d['phai_thu'] ?? 0) }}</td><td>{{ $d['trung_voi'] ?? '' }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
