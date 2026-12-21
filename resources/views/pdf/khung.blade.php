<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="utf-8">
<style>
    @font-face { font-family: 'TimesVN'; font-style: normal; font-weight: normal; src: url('{{ public_path('fonts/LiberationSerif-Regular.ttf') }}') format('truetype'); }
    @font-face { font-family: 'TimesVN'; font-style: normal; font-weight: bold; src: url('{{ public_path('fonts/LiberationSerif-Bold.ttf') }}') format('truetype'); }
    @font-face { font-family: 'TimesVN'; font-style: italic; font-weight: normal; src: url('{{ public_path('fonts/LiberationSerif-Italic.ttf') }}') format('truetype'); }
    @font-face { font-family: 'TimesVN'; font-style: italic; font-weight: bold; src: url('{{ public_path('fonts/LiberationSerif-BoldItalic.ttf') }}') format('truetype'); }
    @page { size: A4 {{ $huong ?? 'portrait' }}; margin: 12mm 12mm 12mm 14mm; }
    body { font-family: 'TimesVN', 'DejaVu Serif', serif; font-size: 12pt; line-height: 1.25; color: #000; }
    table { border-collapse: collapse; width: 100%; }
    .dau td { text-align: center; vertical-align: top; font-weight: bold; font-size: 12pt; }
    .gach { border-bottom: 1px solid #000; padding-bottom: 1px; }
    .ngay-thang { text-align: right; font-style: italic; font-size: 11pt; margin: 14px 0; }
    .tieu-de { text-align: center; font-weight: bold; font-size: 14pt; margin: 6px 0 14px; line-height: 1.3; }
    .dieu-kien { text-align: center; font-style: italic; margin: -8px 0 12px; }
    .bang th, .bang td { border: 1px solid #555; padding: 3px 4px; vertical-align: middle; }
    .bang th { text-align: center; font-weight: bold; }
    .bang thead { display: table-header-group; }
    .bang tr { page-break-inside: avoid; }
    .bang tfoot td { font-weight: bold; }
    .giua { text-align: center; } .phai { text-align: right; white-space: nowrap; }
    .bang-chu { margin: 10px 0 14px 15px; }
    .ky td { text-align: center; vertical-align: top; font-weight: bold; }
    .ky .ten { padding-top: 60px; }
    .trang { page-break-after: always; } .trang:last-child { page-break-after: auto; }
    .nho { font-size: 10.5pt; }
</style>
</head>
<body>
@yield('noi-dung')
</body>
</html>
