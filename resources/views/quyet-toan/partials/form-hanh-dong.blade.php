<form method="POST" action="{{ route('quyet-toan.hanh-dong', $phieu) }}" data-xac-nhan="{{ $xacNhan }}" data-tieu-de="{{ $hd->nhan() }}" data-chu-nut="{{ $hd->nhan() }}" data-mau-nut="{{ str_replace('btn-outline-', 'btn-', $mau) }}" @if ($lyDo) data-ly-do @endif>
    @csrf
    <input type="hidden" name="hanh_dong" value="{{ $hd->value }}">
    <button class="btn btn-sm {{ $mau }}"><i class="bi {{ $icon }} me-1"></i>{{ $hd->nhan() }}</button>
</form>
