@props(['nhan', 'so', 'icon' => 'bi-cash', 'mau' => 'primary', 'phu' => null])
<div class="the-so d-flex align-items-center gap-3">
    <div class="bieu-tuong bg-{{ $mau }}-subtle text-{{ $mau }}"><i class="bi {{ $icon }}"></i></div>
    <div class="flex-grow-1 min-w-0">
        <div class="nhan">{{ $nhan }}</div>
        <div class="so">{{ $so }}</div>
        @if ($phu)<div class="small text-body-secondary">{{ $phu }}</div>@endif
    </div>
</div>
