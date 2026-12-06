{{--
    Bản in PDF (dompdf), khổ A4 ngang, bố cục theo 3 mẫu "BẢNG THANH TOÁN PHÍ DỊCH VỤ".
    Font: Liberation Serif (tương đương Times New Roman về kích thước chữ, có đủ dấu tiếng Việt,
    giấy phép SIL OFL) đặt ở public/fonts.
--}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <style>
        @font-face { font-family: 'TimesVN'; font-style: normal; font-weight: normal; src: url('{{ public_path('fonts/LiberationSerif-Regular.ttf') }}') format('truetype'); }
        @font-face { font-family: 'TimesVN'; font-style: normal; font-weight: bold; src: url('{{ public_path('fonts/LiberationSerif-Bold.ttf') }}') format('truetype'); }
        @font-face { font-family: 'TimesVN'; font-style: italic; font-weight: normal; src: url('{{ public_path('fonts/LiberationSerif-Italic.ttf') }}') format('truetype'); }
        @font-face { font-family: 'TimesVN'; font-style: italic; font-weight: bold; src: url('{{ public_path('fonts/LiberationSerif-BoldItalic.ttf') }}') format('truetype'); }
        @page { size: A4 landscape; margin: 8mm 10mm 8mm 10mm; }
        body { font-family: 'TimesVN', 'DejaVu Serif', serif; font-size: 12pt; line-height: 1.2; color: #000; }
        .trang { page-break-after: always; }
        .trang:last-child { page-break-after: auto; }
        table { border-collapse: collapse; width: 100%; }
        .bang { table-layout: fixed; font-size: 11pt; line-height: 1.1; }
        .bang tr.rong td { border: 0; padding: 0; height: 0; line-height: 0; font-size: 0; }
        .dau td { vertical-align: top; text-align: center; padding: 0; }
        .gach { display: inline-block; border-bottom: 1px solid #000; padding-bottom: 1px; }
        .tieu-de { text-align: center; font-weight: bold; margin: 6px 0 5px; line-height: 1.15; }
        .tieu-de .lon { font-size: 13pt; }
        .bang th, .bang td { border: 1px solid #000; padding: 2px 3px; vertical-align: middle; }
        .bang th { text-align: center; font-weight: bold; }
        .bang thead { display: table-header-group; }
        .bang tr { page-break-inside: avoid; }
        .bang { page-break-inside: avoid; }
        .bang.noi-tiep { margin-top: -1px; }
        .giu-cung-trang { page-break-inside: avoid; } /* phần cuối bảng + chữ ký luôn chung một trang */
        .giua { text-align: center; }
        .bang td.so { white-space: nowrap; } /* dãy số (tiền, CCCD, MST, số tài khoản) không ngắt giữa chừng */
        .phai { text-align: right; }
        .dam { font-weight: bold; }
        .nghieng { font-style: italic; }
        .phan { font-weight: bold; text-align: left; }
        .nguon { margin-top: 3px; }
        .ky { margin-top: 4px; page-break-inside: avoid; }
        .ky td { width: 25%; text-align: center; vertical-align: top; }
        .ky .ngay { font-style: italic; }
        .ky .ten { padding-top: 48px; font-weight: bold; }
    </style>
</head>
<body>
@foreach ($dsBang as $soBang)
    <div class="trang">
        @include('tuyen-sinh.pdf.dau-trang', ['coDonViTuyenSinh' => $soBang !== 1])
        @include('tuyen-sinh.pdf.bang-'.$soBang)
    </div>
@endforeach
</body>
</html>
