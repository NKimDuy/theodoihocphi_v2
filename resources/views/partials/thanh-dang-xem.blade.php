@isset($dangXem)
<div class="thanh-dang-xem px-3 py-2 d-flex flex-wrap align-items-center gap-2 khong-in">
    <span class="text-body-secondary small">Đang xem:</span>
    <span class="chip"><i class="bi bi-building"></i>
        @if ($dangXem['tat_ca']) Tất cả đơn vị @elseif ($dangXem['don_vi']) {{ $dangXem['don_vi']->ma }} – {{ \Illuminate\Support\Str::limit($dangXem['don_vi']->ten, 48) }} @else (chưa được gán đơn vị) @endif
    </span>
    <span class="chip"><i class="bi bi-calendar3"></i> {{ \App\Support\KyHoc::nhanNhhk($dangXem['nhhk']) }}</span>
    <button class="btn btn-sm btn-outline-primary ms-auto" data-bs-toggle="collapse" data-bs-target="#khung-doi-dang-xem"><i class="bi bi-arrow-left-right me-1"></i>Đổi</button>
    <div class="collapse w-100" id="khung-doi-dang-xem">
        <form method="POST" action="{{ route('dang-xem.doi') }}" class="row g-2 pt-2">
            @csrf
            <div class="col-md-6">
                <select name="don_vi_id" class="form-select form-select-sm chon-tim" @disabled($dangXem['mot_don_vi'])>
                    @if (auth()->user()->laNoiBo())<option value="tat_ca" @selected($dangXem['tat_ca'])>Tất cả đơn vị</option>@endif
                    @foreach ($dangXem['danh_sach'] as $dv)
                        <option value="{{ $dv->id }}" @selected($dangXem['don_vi']?->id === $dv->id)>{{ $dv->ma }} – {{ $dv->ten }}{{ $dv->con_quyet_toan ? '' : ' (ngừng quyết toán)' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="nhhk" class="form-select form-select-sm">
                    @foreach (\App\Support\KyHoc::danhSachHocKy() as $ma => $nhan)
                        <option value="{{ $ma }}" @selected($dangXem['nhhk'] === (string) $ma)>{{ $nhan }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-check2 me-1"></i>Áp dụng</button></div>
        </form>
    </div>
</div>
@endisset
