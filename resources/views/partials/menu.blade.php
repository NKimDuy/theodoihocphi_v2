@php
    $u = auth()->user();
    $muc = fn (string $route, string $icon, string $chu, string $kichHoat = null) => [$route, $icon, $chu, $kichHoat ?? $route];
@endphp
<aside class="app-sidebar">
    <div class="sidebar-brand">
        <a href="{{ route('trang-chu') }}" class="brand-link">
            <span class="brand-text"><b>Theo dõi</b> học phí</span>
        </a>
    </div>
    <div class="sidebar-wrapper">
        <div class="user-panel">
            <img src="{{ asset('img/ava_user.png') }}" alt="">
            <div class="info">
                <p>{{ $u->ho_ten }}</p>
                <span><i class="bi bi-circle-fill text-success"></i> {{ $u->vai_tro->nhan() }}</span>
            </div>
        </div>
        <nav>
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu">
                <li class="nav-item"><a href="{{ route('trang-chu') }}" class="nav-link {{ request()->routeIs('trang-chu') ? 'active' : '' }}"><i class="nav-icon bi bi-speedometer2"></i><p>Trang chủ</p></a></li>

                <li class="nav-header">TRA CỨU</li>
                <li class="nav-item"><a href="{{ route('tra-cuu.index') }}" class="nav-link {{ request()->routeIs('tra-cuu.*') ? 'active' : '' }}"><i class="nav-icon bi bi-search"></i><p>Tra cứu đơn vị</p></a></li>
                <li class="nav-item"><a href="{{ route('sinh-vien.tim') }}" class="nav-link {{ request()->routeIs('sinh-vien.*') ? 'active' : '' }}"><i class="nav-icon bi bi-person-vcard"></i><p>Sinh viên</p></a></li>
                <li class="nav-item"><a href="{{ route('doi-chieu.index') }}" class="nav-link {{ request()->routeIs('doi-chieu.*') ? 'active' : '' }}"><i class="nav-icon bi bi-clipboard2-check"></i><p>Đối chiếu tiền đã đóng</p></a></li>

                <li class="nav-header">QUYẾT TOÁN</li>
                <li class="nav-item"><a href="{{ route('quyet-toan.index', ['loai' => 'hoc-phi']) }}" class="nav-link {{ request()->routeIs('quyet-toan.*') && request('loai', optional(request()->route('phieu'))->loai?->duongDan()) === 'hoc-phi' ? 'active' : '' }}"><i class="nav-icon bi bi-credit-card-2-front"></i><p>Quyết toán học phí</p></a></li>
                <li class="nav-item"><a href="{{ route('quyet-toan.index', ['loai' => 'thi']) }}" class="nav-link {{ request()->routeIs('quyet-toan.*') && request('loai', optional(request()->route('phieu'))->loai?->duongDan()) === 'thi' ? 'active' : '' }}"><i class="nav-icon bi bi-journal-check"></i><p>Quyết toán thi</p></a></li>
                @if ($u->laNoiBo())
                    <li class="nav-item"><a href="{{ route('tuyen-sinh.index') }}" class="nav-link {{ request()->routeIs('tuyen-sinh.*') ? 'active' : '' }}"><i class="nav-icon bi bi-person-plus"></i><p>Quyết toán tuyển sinh</p></a></li>
                @endif
                @if ($u->coQuyen(\App\Enums\QuyenThem::XemThongKe) || $u->laNoiBo())
                    <li class="nav-item"><a href="{{ route('thong-ke.index') }}" class="nav-link {{ request()->routeIs('thong-ke.*') ? 'active' : '' }}"><i class="nav-icon bi bi-bar-chart-line"></i><p>Thống kê</p></a></li>
                @endif

                @if ($u->laNoiBo())
                    <li class="nav-header">DANH MỤC</li>
                    <li class="nav-item"><a href="{{ route('danh-muc.don-vi.index') }}" class="nav-link {{ request()->routeIs('danh-muc.don-vi.*') ? 'active' : '' }}"><i class="nav-icon bi bi-building"></i><p>Đơn vị</p></a></li>
                    <li class="nav-item"><a href="{{ route('danh-muc.lop.index') }}" class="nav-link {{ request()->routeIs('danh-muc.lop.*') ? 'active' : '' }}"><i class="nav-icon bi bi-diagram-3"></i><p>Lớp &amp; phân công</p></a></li>
                    <li class="nav-item"><a href="{{ route('yeu-cau.index') }}" class="nav-link {{ request()->routeIs('yeu-cau.*') ? 'active' : '' }}"><i class="nav-icon bi bi-inbox"></i><p>Yêu cầu danh mục
                        @php $choDuyet = \App\Models\YeuCauDanhMuc::where('trang_thai', 'cho_xu_ly')->count(); @endphp
                        @if ($choDuyet && $u->laAdmin())<span class="nav-badge badge text-bg-warning me-3">{{ $choDuyet }}</span>@endif
                    </p></a></li>
                @endif

                @if ($u->laAdmin())
                    <li class="nav-header">QUẢN TRỊ</li>
                    <li class="nav-item"><a href="{{ route('admin.nguoi-dung.index') }}" class="nav-link {{ request()->routeIs('admin.nguoi-dung.*') ? 'active' : '' }}"><i class="nav-icon bi bi-people"></i><p>Người dùng</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.bang-quyen') }}" class="nav-link {{ request()->routeIs('admin.bang-quyen') ? 'active' : '' }}"><i class="nav-icon bi bi-grid-3x3-gap"></i><p>Bảng quyền</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.api.index') }}" class="nav-link {{ request()->routeIs('admin.api.*') ? 'active' : '' }}"><i class="nav-icon bi bi-plug"></i><p>Kiểm tra API</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.nhat-ky.index') }}" class="nav-link {{ request()->routeIs('admin.nhat-ky.*') ? 'active' : '' }}"><i class="nav-icon bi bi-clock-history"></i><p>Nhật ký</p></a></li>
                    <li class="nav-item"><a href="{{ route('admin.he-thong.index') }}" class="nav-link {{ request()->routeIs('admin.he-thong.*') ? 'active' : '' }}"><i class="nav-icon bi bi-gear"></i><p>Hệ thống</p></a></li>
                @endif

                <li class="nav-header">KHÁC</li>
                <li class="nav-item"><a href="{{ route('huong-dan.index') }}" class="nav-link {{ request()->routeIs('huong-dan.*') ? 'active' : '' }}"><i class="nav-icon bi bi-question-circle"></i><p>Hướng dẫn</p></a></li>
            </ul>
        </nav>
    </div>
</aside>
