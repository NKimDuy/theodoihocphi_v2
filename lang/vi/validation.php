<?php

/*
 * Thông báo kiểm tra dữ liệu bằng tiếng Việt (chỉ gồm các quy tắc hệ thống đang dùng).
 * Muốn bổ sung quy tắc khác, thêm khóa tương ứng theo file lang/en/validation.php của Laravel.
 */
return [
    'array' => ':attribute không hợp lệ.',
    'date' => ':attribute không phải là ngày hợp lệ.',
    'extensions' => ':attribute phải là file có đuôi: :values.',
    'file' => ':attribute phải là một file.',
    'in' => ':attribute không hợp lệ.',
    'integer' => ':attribute phải là số nguyên.',
    'max' => [
        'file' => ':attribute không được lớn hơn :max KB.',
        'numeric' => ':attribute không được lớn hơn :max.',
        'string' => ':attribute không được dài quá :max ký tự.',
        'array' => ':attribute không được quá :max phần tử.',
    ],
    'min' => [
        'file' => ':attribute phải lớn hơn :min KB.',
        'numeric' => ':attribute phải lớn hơn hoặc bằng :min.',
        'string' => ':attribute phải có ít nhất :min ký tự.',
        'array' => ':attribute phải có ít nhất :min phần tử.',
    ],
    'regex' => ':attribute không đúng định dạng.',
    'required' => 'Chưa nhập :attribute.',
    'string' => ':attribute phải là chuỗi ký tự.',
    'email' => ':attribute phải là địa chỉ email hợp lệ.',

    'attributes' => [
        'email' => 'Email',
        'password' => 'Mật khẩu',
        'ma_dvlk' => 'Đơn vị liên kết',
        'file_danh_sach' => 'File danh sách sinh viên',
    ],
];
