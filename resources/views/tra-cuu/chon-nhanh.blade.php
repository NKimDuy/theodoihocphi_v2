{{-- Chọn nhanh đơn vị + học kỳ ngay trên trang (ghi luôn vào "Đang xem") --}}
@php $dx = $dangXem; @endphp
<form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
    @if (! $dx['mot_don_vi'])
        <select name="don_vi_id" class="form-select form-select-sm chon-tim" style="min-width:260px" onchange="this.form.submit()">
            <option value="">— Chọn đơn vị —</option>
            @foreach ($dx['danh_sach'] as $dv)<option value="{{ $dv->id }}" @selected($dx['don_vi']?->id === $dv->id)>{{ $dv->ma }} – {{ $dv->ten }}</option>@endforeach
        </select>
    @endif
    <select name="nhhk" class="form-select form-select-sm" style="max-width:220px" onchange="this.form.submit()">
        @foreach (App\Support\KyHoc::danhSachHocKy() as $ma => $nhan)<option value="{{ $ma }}" @selected($dx['nhhk'] === (string) $ma)>{{ $nhan }}</option>@endforeach
    </select>
</form>
