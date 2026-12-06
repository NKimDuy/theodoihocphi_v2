<?php

// Sinh bộ số mẫu + kết quả của bản PHP để đối chiếu với bản JavaScript.
$goc = dirname(__DIR__, 2);
require $goc.'/app/Services/TuyenSinh/SoThanhChu.php';
require $goc.'/app/Services/TuyenSinh/TinhToanThanhToan.php';

use App\Services\TuyenSinh\SoThanhChu;
use App\Services\TuyenSinh\TinhToanThanhToan;

mt_srand(20261204);
$so = [0, 1, 4, 5, 10, 11, 14, 15, 20, 21, 24, 25, 100, 101, 104, 105, 110, 111, 114, 115, 1000, 1001, 1010, 1100,
    10000, 100000, 1000000, 1000001, 1000000000, 1000005000, 1000000000000, 17904000, 8001000, 1800000, 118020000];
for ($i = 0; $i < 3000; $i++) {
    $so[] = mt_rand(0, 999999999999);
}
$docSo = [];
foreach ($so as $s) {
    $docSo[$s] = SoThanhChu::tienDongChan($s);
}
$nhan = [];
for ($i = 0; $i < 1000; $i++) {
    $t = mt_rand(0, 50000000000);
    $p = mt_rand(0, 10000);
    $nhan[] = [$t, $p, TinhToanThanhToan::nhanTyLe($t, $p)];
}
echo json_encode(['doc_so' => $docSo, 'nhan_ty_le' => $nhan], JSON_UNESCAPED_UNICODE);
