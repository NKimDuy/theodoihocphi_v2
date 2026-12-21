@extends('layouts.app')
@section('title', 'Hướng dẫn')
@section('tieu_de_phu', 'sử dụng hệ thống')
@section('content')
<div class="row g-3">
    <div class="col-lg-3">
        <div class="card position-sticky" style="top:1rem">
            <div class="card-header"><h2 class="card-title h6 mb-0 fw-bold"><i class="bi bi-question-circle me-1"></i>Hướng dẫn</h2></div>
            <div class="list-group list-group-flush">
                @foreach ($muc as $v => $m)
                    @if (count($muc) > 1)<div class="list-group-item small fw-bold text-uppercase text-body-secondary bg-body-tertiary">{{ $m['ten'] }}</div>@endif
                    @foreach ($m['bai'] as $b)
                        <a href="{{ route('huong-dan.show', [$v, $b['bai']]) }}" class="list-group-item list-group-item-action {{ $v === $vaiTro && $b['bai'] === $bai ? 'active' : '' }}">{{ $b['tieu_de'] }}</a>
                    @endforeach
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-9">
        <article class="card"><div class="card-body p-4 p-lg-5 noi-dung-huong-dan">{!! $html !!}</div></article>
    </div>
</div>
@endsection
