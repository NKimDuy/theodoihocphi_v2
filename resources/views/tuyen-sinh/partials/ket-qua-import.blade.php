{{-- Bảng lỗi khi file danh sách sinh viên không hợp lệ (không có gì được lưu). --}}
@php $kqImport = session('ket_qua_import'); @endphp
@if ($kqImport)
    <div class="card the-loi">
        <div class="card-header">
            <h3 class="card-title"><i class="bi bi-x-circle text-red"></i>
                File "{{ $kqImport['ten_file'] }}" có {{ $kqImport['tong_loi'] }} lỗi — chưa lưu dữ liệu
            </h3>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-sm table-striped">
                <thead><tr><th style="width:110px" class="text-center">Dòng trong file</th><th>Nội dung lỗi</th></tr></thead>
                <tbody>
                @foreach ($kqImport['loi'] as $loi)
                    <tr>
                        <td class="text-center">{{ $loi['dong'] ?? '—' }}</td>
                        <td>{{ $loi['noi_dung'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
            @if ($kqImport['tong_loi'] > count($kqImport['loi']))
                <p class="text-muted" style="padding:8px">… và {{ $kqImport['tong_loi'] - count($kqImport['loi']) }} lỗi khác. Sửa các lỗi trên rồi tải lên lại để xem tiếp.</p>
            @endif
        </div>
        <div class="card-footer">Sửa file theo các lỗi trên rồi tải lên lại.</div>
    </div>
@endif
