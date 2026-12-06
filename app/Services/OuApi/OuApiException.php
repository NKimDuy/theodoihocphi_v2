<?php

namespace App\Services\OuApi;

use RuntimeException;

/** Lỗi khi gọi API của Trường (mất kết nối, sai token, dữ liệu trả về không đúng...). */
class OuApiException extends RuntimeException
{
}
