<?php

namespace App\Support;

use App\Models\DonVi;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * "Đang xem": đơn vị + học kỳ chọn một lần, dùng xuyên suốt (nhớ trong session),
 * giống hệ thống cũ. Trang nào cần thì đọc LuaChon::hienTai(); nút "Đổi" ghi lại bằng LuaChon::ghi().
 *
 * Khi bấm một nút xử lý, trang luôn GỬI KÈM đơn vị/học kỳ đang hiện trên trang đó,
 * nên nếu tab khác đổi lựa chọn thì tab này vẫn xử lý đúng cái đang nhìn thấy.
 */
class LuaChon
{
    /** @return array{don_vi: ?DonVi, nhhk: string, tat_ca: bool, mot_don_vi: bool, danh_sach: \Illuminate\Support\Collection} */
    public static function hienTai(Request $request, User $user): array
    {
        $danhSach = $user->donViDuocXem()->get(['id', 'ma', 'ten', 'con_quyet_toan']);
        $id = $request->session()->get('dang_xem.don_vi_id');
        $tatCa = $user->laNoiBo() && $id === 'tat_ca';

        $donVi = $tatCa ? null : $danhSach->firstWhere('id', (int) $id);
        if (! $tatCa && $donVi === null) {
            // Mặc định: ĐVLK lấy đơn vị đầu tiên của mình; kế toán, admin xem "Tất cả".
            if ($user->laNoiBo()) {
                $tatCa = true;
            } else {
                $donVi = $danhSach->first();
            }
        }

        $nhhk = (string) $request->session()->get('dang_xem.nhhk', KyHoc::nhhkHienTai());

        return [
            'don_vi' => $donVi,
            'nhhk' => $nhhk,
            'tat_ca' => $tatCa,
            'mot_don_vi' => ! $user->laNoiBo() && $danhSach->count() === 1,
            'danh_sach' => $danhSach,
        ];
    }

    public static function ghi(Request $request, User $user, ?string $donViId, ?string $nhhk): void
    {
        if ($donViId !== null) {
            if ($donViId === 'tat_ca' && $user->laNoiBo()) {
                $request->session()->put('dang_xem.don_vi_id', 'tat_ca');
            } elseif (ctype_digit($donViId) && $user->xemDuocDonVi((int) $donViId)) {
                $request->session()->put('dang_xem.don_vi_id', (int) $donViId);
            }
        }

        if ($nhhk !== null && preg_match('/^\d{4}[123]$/', $nhhk)) {
            $request->session()->put('dang_xem.nhhk', $nhhk);
        }
    }
}
