{{-- Nút xuất cho màn hình danh sách: giữ nguyên bộ lọc đang dùng, thêm ?xuat=… --}}
<x-nut-xuat :pdf="request()->fullUrlWithQuery(['xuat' => 'pdf', 'page' => null])" :excel="request()->fullUrlWithQuery(['xuat' => 'excel', 'page' => null])" />
