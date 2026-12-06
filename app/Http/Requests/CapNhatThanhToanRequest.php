<?php

namespace App\Http\Requests;

use App\Support\DinhDang;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Kiểm tra dữ liệu khi bấm "Lưu" (hoặc "Lưu và hoàn tất", "Lưu và xác nhận đã thanh toán")
 * trên màn hình 3 bảng thanh toán.
 */
class CapNhatThanhToanRequest extends FormRequest
{
    /** MST: 10 số (tổ chức), 10 số + "-" + 3 số (chi nhánh), 12 số (cá nhân dùng số CCCD) hoặc 13 số. */
    private const MST = '/^(\d{10}|\d{12}|\d{13}|\d{10}-\d{3})$/';

    /** CCCD 12 số; chấp nhận CMND cũ 9 số. */
    private const CCCD = '/^(\d{12}|\d{9})$/';

    private const SO_TAI_KHOAN = '/^[0-9]{6,20}$/';

    private const TY_LE = '/^\d{1,3}([.,]\d{1,2})?$/';

    /** Các ô tiền/số lượng: người dùng thấy "6.600.000", server nhận 6600000. */
    private const O_SO = ['so_tien', 'dinh_muc', 'so_luong_sv', 'thue_tncn'];

    /** Các ô dùng để xác định một dòng có "trống hoàn toàn" hay không (bỏ qua định mức điền sẵn). */
    private const O_NHAN_DIEN_DONG = ['ho_ten', 'cccd', 'mst', 'chuc_vu', 'noi_dung_cong_viec', 'so_tien',
        'so_luong_sv', 'thue_tncn', 'ngan_hang', 'so_tai_khoan'];

    public function authorize(): bool
    {
        return true; // Đã qua middleware auth; chưa phân quyền chi tiết ở bản demo.
    }

    protected function prepareForValidation(): void
    {
        $sach = [
            'dinh_muc_nhan_su' => $this->boPhanCach($this->input('dinh_muc_nhan_su')),
            'ty_le_don_vi' => $this->catKhoangTrang($this->input('ty_le_don_vi')),
            'ty_le_quan_ly' => $this->catKhoangTrang($this->input('ty_le_quan_ly')),
            'mst' => $this->catKhoangTrang($this->input('mst')),
            'so_tai_khoan' => $this->boKhoangTrang($this->input('so_tai_khoan')),
        ];

        foreach (['quan_ly', 'tu_van', 'bo_sung'] as $bang) {
            $ds = [];
            foreach ((array) $this->input($bang, []) as $dong) {
                if (! is_array($dong)) {
                    continue;
                }
                foreach (self::O_SO as $o) {
                    if (array_key_exists($o, $dong)) {
                        $dong[$o] = $this->boPhanCach($dong[$o]);
                    }
                }
                foreach (['cccd', 'mst', 'so_tai_khoan'] as $o) {
                    if (array_key_exists($o, $dong)) {
                        $dong[$o] = $this->boKhoangTrang($dong[$o]);
                    }
                }
                // Bỏ dòng trống hoàn toàn (người dùng bấm "Thêm dòng" nhưng không nhập gì)
                $coDuLieu = false;
                foreach (self::O_NHAN_DIEN_DONG as $o) {
                    if (isset($dong[$o]) && trim((string) $dong[$o]) !== '') {
                        $coDuLieu = true;
                        break;
                    }
                }
                if ($coDuLieu) {
                    $ds[] = $dong;
                }
            }
            $sach[$bang] = $ds;
        }

        $this->merge($sach);
    }

    public function rules(): array
    {
        $tyLeToiDa = function (string $attribute, mixed $value, Closure $fail) {
            if ($value !== null && $value !== '' && (float) str_replace(',', '.', $value) > 100) {
                $fail(':attribute không được lớn hơn 100%.');
            }
        };

        $nguoiNhanChung = fn (string $bang) => [
            "$bang" => ['array'],
            "$bang.*.ho_ten" => ['required', 'string', 'max:100'],
            "$bang.*.cccd" => ['nullable', 'regex:'.self::CCCD],
            "$bang.*.mst" => ['nullable', 'regex:'.self::MST],
            "$bang.*.ngan_hang" => ['nullable', 'string', 'max:255'],
            "$bang.*.so_tai_khoan" => ['nullable', 'regex:'.self::SO_TAI_KHOAN],
        ];

        return [
            'hanh_dong' => ['required', 'in:luu,hoan_tat,da_thanh_toan,tao_bang_bo_sung,xoa_bang_bo_sung'],

            'ten_dvlk' => ['required', 'string', 'max:255'],
            'thoi_gian_tuyen_sinh' => ['nullable', 'string', 'max:255'],
            'khoa_tuyen_sinh' => ['nullable', 'string', 'max:255'],
            'so_hop_dong' => ['nullable', 'string', 'max:100'],
            'ngay_hop_dong' => ['nullable', 'date'],
            'noi_dung_cong_viec' => ['required', 'string', 'max:255'],
            'nguon_kinh_phi' => ['required', 'string', 'max:255'],

            'mst' => ['nullable', 'regex:'.self::MST],
            'ty_le_don_vi' => ['nullable', 'regex:'.self::TY_LE, $tyLeToiDa],
            'dinh_muc_nhan_su' => ['required', 'integer', 'min:0', 'max:100000000'],
            'ngan_hang' => ['nullable', 'string', 'max:255'],
            'so_tai_khoan' => ['nullable', 'regex:'.self::SO_TAI_KHOAN],
            'ty_le_quan_ly' => ['nullable', 'regex:'.self::TY_LE, $tyLeToiDa],

            'ngay_lap' => ['required', 'date'],
            'ky_ban_giam_hieu' => ['nullable', 'string', 'max:100'],
            'ky_phu_trach_ke_toan' => ['nullable', 'string', 'max:100'],
            'ky_lanh_dao_don_vi' => ['nullable', 'string', 'max:100'],
            'ky_nguoi_lap_bang' => ['nullable', 'string', 'max:100'],
        ]
        + $nguoiNhanChung('quan_ly') + [
            'quan_ly.*.chuc_vu' => ['nullable', 'string', 'max:255'],
            'quan_ly.*.so_tien' => ['nullable', 'integer', 'min:0'],
        ]
        + $nguoiNhanChung('tu_van') + [
            'tu_van.*.chuc_vu' => ['nullable', 'string', 'max:255'],
            'tu_van.*.dinh_muc' => ['required', 'integer', 'min:0', 'max:100000000'],
            'tu_van.*.so_luong_sv' => ['required', 'integer', 'min:1', 'max:100000'],
        ]
        + $nguoiNhanChung('bo_sung') + [
            'bo_sung.*.noi_dung_cong_viec' => ['nullable', 'string', 'max:255'],
            'bo_sung.*.dinh_muc' => ['required', 'integer', 'min:0', 'max:100000000'],
            'bo_sung.*.so_luong_sv' => ['required', 'integer', 'min:1', 'max:100000'],
            'bo_sung.*.thue_tncn' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function attributes(): array
    {
        $ten = [
            'ten_dvlk' => 'Tên đơn vị', 'thoi_gian_tuyen_sinh' => 'Thời gian tuyển sinh',
            'khoa_tuyen_sinh' => 'Khóa tuyển sinh', 'so_hop_dong' => 'Số hợp đồng', 'ngay_hop_dong' => 'Ngày hợp đồng',
            'noi_dung_cong_viec' => 'Nội dung công việc', 'nguon_kinh_phi' => 'Nguồn kinh phí',
            'mst' => 'MST của đơn vị', 'ty_le_don_vi' => 'Tỷ lệ chi cho đơn vị',
            'dinh_muc_nhan_su' => 'Định mức nhân sự tuyển sinh', 'ngan_hang' => 'Ngân hàng của đơn vị',
            'so_tai_khoan' => 'Số tài khoản của đơn vị', 'ty_le_quan_ly' => 'Tỷ lệ chi phí quản lý',
            'ngay_lap' => 'Ngày lập bảng', 'ky_ban_giam_hieu' => 'Họ tên Ban Giám Hiệu',
            'ky_phu_trach_ke_toan' => 'Họ tên Phụ trách kế toán', 'ky_lanh_dao_don_vi' => 'Họ tên Lãnh đạo đơn vị',
            'ky_nguoi_lap_bang' => 'Họ tên Người lập bảng',
        ];

        $cot = ['ho_ten' => 'Họ và tên', 'cccd' => 'CCCD', 'mst' => 'MST', 'chuc_vu' => 'Chức vụ',
            'noi_dung_cong_viec' => 'Nội dung công việc', 'so_tien' => 'Mức chi cho nhân sự',
            'dinh_muc' => 'Định mức/SV', 'so_luong_sv' => 'Số lượng SV', 'thue_tncn' => 'Thuế TNCN',
            'ngan_hang' => 'Ngân hàng', 'so_tai_khoan' => 'Số tài khoản'];
        $bang = ['quan_ly' => 'bảng 2 phần I', 'tu_van' => 'bảng 2 phần II', 'bo_sung' => 'bảng 3'];

        foreach ($bang as $k => $tenBang) {
            foreach ($cot as $c => $tenCot) {
                $ten["$k.*.$c"] = "$tenCot ($tenBang, dòng :position)";
            }
        }

        return $ten;
    }

    public function messages(): array
    {
        return [
            'mst.regex' => 'MST của đơn vị phải gồm 10, 12 hoặc 13 chữ số (hoặc dạng 10 số-3 số).',
            '*.*.mst.regex' => ':attribute phải gồm 10, 12 hoặc 13 chữ số (hoặc dạng 10 số-3 số).',
            '*.*.cccd.regex' => ':attribute phải gồm 12 chữ số (hoặc 9 chữ số nếu là CMND cũ).',
            'so_tai_khoan.regex' => 'Số tài khoản của đơn vị chỉ gồm 6 đến 20 chữ số.',
            '*.*.so_tai_khoan.regex' => ':attribute chỉ gồm 6 đến 20 chữ số.',
            'ty_le_don_vi.regex' => 'Tỷ lệ chi cho đơn vị phải là số, tối đa 2 chữ số thập phân (ví dụ 20 hoặc 2,5).',
            'ty_le_quan_ly.regex' => 'Tỷ lệ chi phí quản lý phải là số, tối đa 2 chữ số thập phân (ví dụ 5 hoặc 2,5).',
        ];
    }

    /**
     * Dữ liệu đã kiểm tra, chuyển sang đúng kiểu để lưu database.
     */
    public function duLieuLuu(): array
    {
        $v = $this->validated();

        $thongTin = [
            'ten_dvlk' => trim($v['ten_dvlk']),
            'thoi_gian_tuyen_sinh' => $v['thoi_gian_tuyen_sinh'] ?? null,
            'khoa_tuyen_sinh' => $v['khoa_tuyen_sinh'] ?? null,
            'so_hop_dong' => $v['so_hop_dong'] ?? null,
            'ngay_hop_dong' => $v['ngay_hop_dong'] ?? null,
            'noi_dung_cong_viec' => trim($v['noi_dung_cong_viec']),
            'nguon_kinh_phi' => trim($v['nguon_kinh_phi']),
            'mst' => $v['mst'] ?? null,
            'ty_le_don_vi' => DinhDang::docTyLe($v['ty_le_don_vi'] ?? null),
            'dinh_muc_nhan_su' => (int) $v['dinh_muc_nhan_su'],
            'ngan_hang' => $v['ngan_hang'] ?? null,
            'so_tai_khoan' => $v['so_tai_khoan'] ?? null,
            'ty_le_quan_ly' => DinhDang::docTyLe($v['ty_le_quan_ly'] ?? null),
            'ngay_lap' => $v['ngay_lap'],
            'ky_ban_giam_hieu' => $v['ky_ban_giam_hieu'] ?? null,
            'ky_phu_trach_ke_toan' => $v['ky_phu_trach_ke_toan'] ?? null,
            'ky_lanh_dao_don_vi' => $v['ky_lanh_dao_don_vi'] ?? null,
            'ky_nguoi_lap_bang' => $v['ky_nguoi_lap_bang'] ?? null,
        ];

        $chung = fn (array $d) => [
            'ho_ten' => trim($d['ho_ten']),
            'cccd' => $d['cccd'] ?? null,
            'mst' => $d['mst'] ?? null,
            'ngan_hang' => $d['ngan_hang'] ?? null,
            'so_tai_khoan' => $d['so_tai_khoan'] ?? null,
        ];

        return [
            'thong_tin' => $thongTin,
            'quan_ly' => array_map(fn ($d) => $chung($d) + [
                'chuc_vu' => $d['chuc_vu'] ?? null,
                'so_tien' => isset($d['so_tien']) ? (int) $d['so_tien'] : null,
            ], $v['quan_ly'] ?? []),
            'tu_van' => array_map(fn ($d) => $chung($d) + [
                'chuc_vu' => $d['chuc_vu'] ?? null,
                'dinh_muc' => (int) $d['dinh_muc'],
                'so_luong_sv' => (int) $d['so_luong_sv'],
            ], $v['tu_van'] ?? []),
            'bo_sung' => array_map(fn ($d) => $chung($d) + [
                'noi_dung_cong_viec' => $d['noi_dung_cong_viec'] ?? null,
                'dinh_muc' => (int) $d['dinh_muc'],
                'so_luong_sv' => (int) $d['so_luong_sv'],
                'thue_tncn' => isset($d['thue_tncn']) ? (int) $d['thue_tncn'] : 0,
            ], $v['bo_sung'] ?? []),
        ];
    }

    /** "6.600.000" / "6,600,000" / " 6600000 " -> "6600000" (giữ nguyên nếu có ký tự lạ để rule integer báo lỗi). */
    private function boPhanCach(mixed $v): mixed
    {
        if (! is_string($v)) {
            return $v;
        }
        $s = trim($v);
        if ($s === '') {
            return null;
        }

        // Chỉ bỏ dấu khi đúng kiểu phân cách hàng nghìn (nhóm 3 chữ số), để "1,5" không bị hiểu thành 15.
        $s = preg_replace('/\s+/', '', $s);
        if (preg_match('/^\d+$/', $s) || preg_match('/^\d{1,3}([.,])\d{3}(\1\d{3})*$/', $s)) {
            return preg_replace('/[.,]/', '', $s);
        }

        return $s;
    }

    private function boKhoangTrang(mixed $v): mixed
    {
        return is_string($v) ? (preg_replace('/\s+/', '', $v) ?: null) : $v;
    }

    private function catKhoangTrang(mixed $v): mixed
    {
        return is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v;
    }
}
