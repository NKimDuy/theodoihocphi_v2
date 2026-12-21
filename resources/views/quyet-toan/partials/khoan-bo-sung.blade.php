@php use App\Enums\HanhDongQuyetToan as HD; use App\Support\DinhDang; @endphp
<div class="p-3">
    @if ($phieu->trang_thai === App\Enums\TrangThaiQuyetToan::HoanTat)
        @can('hanhDong', [$phieu, HD::ThemKhoan])
            <form method="POST" action="{{ route('quyet-toan.khoan.them', $phieu) }}" class="row g-2 align-items-end mb-3" data-xac-nhan="Lưu khoản chi bổ sung? <b>Lưu là khóa</b>; sau đó chỉ admin sửa hoặc xóa được." data-chu-nut="Lưu khoản">
                @csrf
                <div class="col-md-3"><label class="form-label small fw-semibold">Số tiền (âm để thu hồi)</label><input name="so_tien" class="form-control form-control-sm" data-o-tien required placeholder="ví dụ 5.000.000"></div>
                <div class="col-md-7"><label class="form-label small fw-semibold">Lý do</label><input name="ly_do_khoan" class="form-control form-control-sm" required maxlength="1000"></div>
                <div class="col-md-2"><button class="btn btn-sm btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>Thêm</button></div>
            </form>
        @endcan
    @endif
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th>Ngày</th><th>Người nhập</th><th>Lý do</th><th class="so">Số tiền</th>@if (auth()->user()->laAdmin())<th class="khong-in"></th>@endif</tr></thead>
            <tbody>
            @forelse ($phieu->chiBoSung as $k)
                <tr>
                    <td class="small">{{ $k->created_at->format('d/m/Y H:i') }}</td><td class="small">{{ $k->nguoiTao->ho_ten }}</td><td>{{ $k->ly_do }}</td>
                    <td class="so {{ $k->so_tien < 0 ? 'text-danger' : '' }}">{{ $k->so_tien < 0 ? '-' : '' }}{{ DinhDang::tien(abs($k->so_tien)) }}</td>
                    @if (auth()->user()->laAdmin())
                        <td class="text-end khong-in text-nowrap">
                            <button class="btn btn-sm btn-link" data-bs-toggle="collapse" data-bs-target="#sua-khoan-{{ $k->id }}"><i class="bi bi-pencil"></i></button>
                            <form method="POST" action="{{ route('quyet-toan.khoan.xoa', [$phieu, $k]) }}" class="d-inline" data-xac-nhan="Xóa khoản {{ DinhDang::tien($k->so_tien) }} đ? Khoản vẫn được lưu để tra lại." data-ly-do data-mau-nut="btn-danger" data-chu-nut="Xóa">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    @endif
                </tr>
                @if (auth()->user()->laAdmin())
                    <tr class="collapse" id="sua-khoan-{{ $k->id }}"><td colspan="5">
                        <form method="POST" action="{{ route('quyet-toan.khoan.sua', [$phieu, $k]) }}" class="row g-2">@csrf @method('PUT')
                            <div class="col-md-3"><input name="so_tien" class="form-control form-control-sm" data-o-tien value="{{ $k->so_tien < 0 ? '-' : '' }}{{ DinhDang::tien(abs($k->so_tien)) }}" required></div>
                            <div class="col-md-4"><input name="ly_do_khoan" class="form-control form-control-sm" value="{{ $k->ly_do }}" required></div>
                            <div class="col-md-3"><input name="ly_do_sua" class="form-control form-control-sm" placeholder="Lý do sửa" required></div>
                            <div class="col-md-2"><button class="btn btn-sm btn-warning w-100">Lưu sửa</button></div>
                        </form>
                    </td></tr>
                @endif
            @empty
                <tr><td colspan="5"><x-trong icon="bi-plus-slash-minus" chu="Chưa có khoản chi bổ sung." /></td></tr>
            @endforelse
            </tbody>
            @if ($phieu->chiBoSung->isNotEmpty())<tfoot><tr><td colspan="3">Tổng chi bổ sung</td><td class="so">{{ DinhDang::tien($phieu->tien_bo_sung) }}</td>@if (auth()->user()->laAdmin())<td></td>@endif</tr></tfoot>@endif
        </table>
    </div>
    @if ($khoanDaXoa->isNotEmpty())
        <div class="mt-3 small text-body-secondary"><i class="bi bi-trash3 me-1"></i>Khoản đã xóa (chỉ admin thấy):
            @foreach ($khoanDaXoa as $k) <span class="badge text-bg-light border text-decoration-line-through">{{ DinhDang::tien($k->so_tien) }} đ – {{ \Illuminate\Support\Str::limit($k->ly_do, 30) }}</span> @endforeach
        </div>
    @endif
</div>
