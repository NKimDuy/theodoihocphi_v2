<?php

namespace App\Enums;

/**
 * Loại dòng người nhận tiền trong các bảng thanh toán.
 */
enum LoaiNguoiNhan: string
{
    /** Bảng 2 - phần I: Mức chi phí quản lý (số tiền từng người nhập tay). */
    case QuanLy = 'quan_ly';

    /** Bảng 2 - phần II: Mức chi phụ trách tư vấn tuyển sinh (định mức × số SV). */
    case TuVan = 'tu_van';

    /** Bảng 3: Bảng thanh toán bổ sung (định mức × số SV − thuế TNCN). */
    case BoSung = 'bo_sung';
}
