@extends('layouts.app')
@section('title', 'Kiểm tra API')
@section('tieu_de_phu', 'gọi thử API của Trường')
@section('duong_dan')
    <li>Quản trị</li>
    <li class="active">Kiểm tra API</li>
@endsection
@section('content')
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <button class="btn btn-sm btn-outline-primary ms-auto" id="nut-nhanh"><i class="bi bi-activity me-1"></i>Kiểm tra kết nối nhanh</button>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card mb-3">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-gear me-1"></i>Cấu hình đang dùng</h2></div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item d-flex justify-content-between"><span>Chế độ</span>@if ($cauHinh['gia_lap'])<span class="badge text-bg-warning">Giả lập</span>@else<span class="badge text-bg-success">API thật</span>@endif</li>
                <li class="list-group-item d-flex justify-content-between"><span>Địa chỉ</span><code class="text-break text-end ms-2">{{ $cauHinh['base_url'] }}</code></li>
                <li class="list-group-item d-flex justify-content-between"><span>Token</span><span>{{ $cauHinh['co_token'] ? 'đã cấu hình (ẩn)' : 'CHƯA có' }}</span></li>
                <li class="list-group-item d-flex justify-content-between"><span>Timeout</span><span>{{ $cauHinh['timeout'] }} giây</span></li>
                <li class="list-group-item d-flex justify-content-between"><span>Kiểm tra SSL</span><span>{{ $cauHinh['verify_ssl'] ? 'bật' : 'TẮT' }}</span></li>
            </ul>
            <div class="card-footer small text-body-secondary">Sửa trong file <code>.env</code> (OU_API_*). Token không bao giờ hiện trên trang.</div>
        </div>

        <form class="card" id="form-api">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-send me-1"></i>Gọi thử</h2></div>
            <div class="card-body">
                <label class="form-label fw-semibold">API</label>
                <select class="form-select mb-2" name="api" id="chon-api">
                    @foreach ($danhMuc as $ma => $a)<option value="{{ $ma }}">{{ $a['duong_dan'] }} — {{ $a['mo_ta'] }}</option>@endforeach
                </select>
                <div class="small text-body-secondary mb-3">Hàm trong code: <code id="ten-ham"></code></div>
                <div id="o-tham-so"></div>
                @if ($choLuuMau)
                    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="luu_mau" value="1" id="luu-mau"><label class="form-check-label small" for="luu-mau">Lưu kết quả làm dữ liệu mẫu (chỉ máy dev; có thể chứa thông tin SV thật — không đưa lên git)</label></div>
                @endif
            </div>
            <div class="card-footer"><button class="btn btn-primary w-100" id="nut-goi"><i class="bi bi-play-fill me-1"></i>Gọi API</button></div>
        </form>
    </div>

    <div class="col-xl-8">
        <div class="card mb-3" id="o-ket-qua">
            <div class="card-header d-flex flex-wrap gap-2 align-items-center">
                <h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-braces me-1"></i>Kết quả</h2>
                <span id="tom-tat" class="small ms-auto text-body-secondary">Chưa gọi.</span>
            </div>
            <div class="card-header p-0 border-bottom-0">
                <ul class="nav nav-tabs px-3 pt-2">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#kq-bang">Bảng</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#kq-chuan">JSON đã chuẩn hóa</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#kq-tho">JSON thô ("data")</button></li>
                </ul>
            </div>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="kq-bang"><div class="table-responsive bang-cuon" style="max-height:520px"><table class="table table-sm table-striped small mb-0" id="bang-kq"></table></div></div>
                <div class="tab-pane fade" id="kq-chuan"><pre class="m-0 p-3 small bg-body-tertiary" style="max-height:520px;overflow:auto" id="json-chuan"></pre></div>
                <div class="tab-pane fade" id="kq-tho"><pre class="m-0 p-3 small bg-body-tertiary" style="max-height:520px;overflow:auto" id="json-tho"></pre></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-clock-history me-1"></i>Các lần gọi gần đây</h2><a href="{{ route('admin.nhat-ky.index', ['loai' => 'api']) }}" class="small ms-auto">Xem tất cả</a></div>
            <div class="table-responsive"><table class="table table-sm small mb-0">
                <thead><tr><th>Lúc</th><th>API</th><th>Tham số</th><th>Kết quả</th><th class="so">ms</th></tr></thead>
                <tbody>
                @forelse ($ganDay as $g)
                    <tr class="{{ $g->thanh_cong ? '' : 'table-danger' }}"><td class="text-nowrap">{{ $g->created_at->format('d/m H:i:s') }}</td><td>{{ $g->api }}</td>
                        <td class="font-monospace text-break">{{ json_encode($g->tham_so, JSON_UNESCAPED_UNICODE) }}</td><td>{{ $g->thanh_cong ? $g->so_dong.' dòng' : \Illuminate\Support\Str::limit($g->loi, 80) }}</td><td class="so">{{ $g->thoi_gian_ms }}</td></tr>
                @empty
                    <tr><td colspan="5" class="text-body-secondary p-3">Chưa có.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </div>
    </div>
</div>

<script>
(function () {
    const danhMuc = @json($danhMuc), csrf = document.querySelector('meta[name=csrf-token]').content;
    const chon = document.getElementById('chon-api'), o = document.getElementById('o-tham-so');
    function veThamSo() {
        const a = danhMuc[chon.value]; document.getElementById('ten-ham').textContent = 'OuApiClient::' + a.ham + '()';
        o.innerHTML = Object.keys(a.tham_so).length ? '' : '<div class="small text-body-secondary">API này không cần tham số.</div>';
        for (const [ten, ts] of Object.entries(a.tham_so)) {
            o.insertAdjacentHTML('beforeend', `<div class="mb-2"><label class="form-label small fw-semibold mb-1">${ts.nhan}${ts.bat_buoc ? ' <span class="text-danger">*</span>' : ''}</label>
                <input class="form-control form-control-sm" name="tham_so[${ten}]" value="${ts.mac_dinh ?? ''}" ${ts.bat_buoc ? 'required' : ''}></div>`);
        }
    }
    chon.addEventListener('change', veThamSo); veThamSo();

    const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
    function veBang(du) {
        const t = document.getElementById('bang-kq'), dong = Array.isArray(du) ? du : (du && typeof du === 'object' ? Object.values(du) : []);
        if (!dong.length || typeof dong[0] !== 'object') { t.innerHTML = '<tbody><tr><td class="p-3 text-body-secondary">Không có dòng nào (hoặc dữ liệu không phải dạng bảng — xem tab JSON).</td></tr></tbody>'; return; }
        const cot = [...new Set(dong.flatMap(r => Object.keys(r)))];
        t.innerHTML = '<thead><tr><th>#</th>' + cot.map(c => `<th>${esc(c)}</th>`).join('') + '</tr></thead><tbody>' +
            dong.map((r, i) => '<tr><td>' + (i + 1) + '</td>' + cot.map(c => { const v = r[c]; return `<td class="text-nowrap">${esc(typeof v === 'object' && v !== null ? JSON.stringify(v).slice(0, 80) + '…' : v)}</td>`; }).join('') + '</tr>').join('') + '</tbody>';
    }

    document.getElementById('form-api').addEventListener('submit', async e => {
        e.preventDefault();
        const f = e.target, nut = document.getElementById('nut-goi'), tt = document.getElementById('tom-tat');
        nut.disabled = true; nut.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang gọi…'; tt.textContent = 'Đang gọi…';
        try {
            const r = await fetch(@json(route('admin.api.goi')), {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}, body: new FormData(f)});
            const j = await r.json();
            if (!j.thanh_cong) { tt.innerHTML = `<span class="text-danger fw-semibold"><i class="bi bi-x-circle"></i> ${esc(j.loi || j.message)}</span>` + (j.thoi_gian_ms != null ? ` · ${j.thoi_gian_ms} ms` : ''); veBang([]); document.getElementById('json-chuan').textContent = ''; document.getElementById('json-tho').textContent = ''; return; }
            tt.innerHTML = `<span class="text-success fw-semibold"><i class="bi bi-check-circle"></i> ${j.so_dong} dòng</span> · ${j.thoi_gian_ms} ms` + (j.gia_lap ? ' · <span class="badge text-bg-warning">giả lập</span>' : '') + (j.cat_bot ? ' · chỉ hiện 200 dòng đầu' : '') + (j.tep_mau ? ` · đã lưu ${esc(j.tep_mau)}` : '');
            veBang(j.du_lieu);
            document.getElementById('json-chuan').textContent = JSON.stringify(j.du_lieu, null, 2);
            document.getElementById('json-tho').textContent = JSON.stringify(j.du_lieu_tho, null, 2);
        } catch (err) { tt.innerHTML = '<span class="text-danger">Lỗi mạng: ' + esc(err.message) + '</span>'; }
        finally { nut.disabled = false; nut.innerHTML = '<i class="bi bi-play-fill me-1"></i>Gọi API'; }
    });

    document.getElementById('nut-nhanh').addEventListener('click', async e => {
        const b = e.currentTarget; b.disabled = true;
        const r = await fetch(@json(route('admin.api.kiem-tra-nhanh')), {method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'}});
        const j = await r.json(); b.disabled = false;
        thongBao(j.thanh_cong ? `Kết nối tốt: ${j.so_dong} đơn vị, ${j.thoi_gian_ms} ms.` : 'Không kết nối được: ' + j.loi, j.thanh_cong ? 'success' : 'danger');
    });
})();
</script>
@endsection
