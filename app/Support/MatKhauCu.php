<?php

namespace App\Support;

/**
 * Kiểm tra mật khẩu theo cách của hệ thống cũ (lib/ajax/loginAndLogout/validateLogin.php):
 *  1. bỏ các từ khóa SQL khỏi mật khẩu bằng biểu thức chính quy (không phân biệt hoa thường);
 *  2. qua HTMLPurifier (với chuỗi thường, chủ yếu đổi "&" thành "&amp;" và bỏ thẻ HTML);
 *  3. hash_hmac('sha256', mật khẩu, email) rồi so với password1 hoặc password2.
 * Vì không có HTMLPurifier, thử cả 2 biến thể (có và không đổi "&").
 */
class MatKhauCu
{
    private const TU_KHOA = '/SELECT|select|FROM|from|WHERE|where|JOIN|join|DROP|drop|DELETE|delete|INSERT|insert|UPDATE|update|SET|set|ORDER|order|ROOT|root/i';

    public static function khop(string $matKhau, string $email, ?string ...$maDaLuu): bool
    {
        $daLoc = preg_replace(self::TU_KHOA, '', $matKhau);
        $bienThe = array_unique([$daLoc, str_replace('&', '&amp;', strip_tags($daLoc))]);

        foreach ($bienThe as $bt) {
            $ma = hash_hmac('sha256', $bt, $email);
            foreach ($maDaLuu as $luu) {
                if ($luu !== null && $luu !== '' && hash_equals($luu, $ma)) {
                    return true;
                }
            }
        }

        return false;
    }
}
