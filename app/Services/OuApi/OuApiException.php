<?php

namespace App\Services\OuApi;

use RuntimeException;

/** Lỗi khi gọi API của Trường (mất kết nối, HTTP lỗi, dữ liệu sai định dạng…). */
class OuApiException extends RuntimeException
{
}
