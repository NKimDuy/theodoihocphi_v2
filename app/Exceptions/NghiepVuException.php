<?php

namespace App\Exceptions;

use RuntimeException;

/** Lỗi do vi phạm quy tắc nghiệp vụ (không phải lỗi hệ thống). Thông báo hiện thẳng cho người dùng. */
class NghiepVuException extends RuntimeException
{
    /** @param  list<array>  $chiTiet  danh sách dòng liên quan (ví dụ dòng bị trùng) */
    public function __construct(string $message, public array $chiTiet = [])
    {
        parent::__construct($message);
    }
}
