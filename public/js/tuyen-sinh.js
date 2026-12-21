/**
 * Màn hình nhập 3 bảng thanh toán tiền tuyển sinh.
 *
 *  - Thêm / xóa dòng người nhận (bảng 2 phần I, phần II, bảng 3).
 *  - Định dạng ô tiền khi gõ: 6600000 -> 6.600.000.
 *  - Tính XEM TRƯỚC các ô tự động (mức chi, tổng, thực nhận, số tiền bằng chữ).
 *    Công thức giống hệt app/Services/TuyenSinh/TinhToanThanhToan.php; khi bấm Lưu,
 *    server luôn tính lại, số trên màn hình chỉ để người dùng kiểm tra trước.
 *  - Cảnh báo khi rời trang mà chưa lưu.
 */
(function (window, $) {
    'use strict';

    // ------------------------------------------------------------------ Đọc số thành chữ
    // Bản JavaScript của App\Services\TuyenSinh\SoThanhChu (đã đối chiếu kết quả với bản PHP).
    var CHU_SO = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
    var TEN_NHOM = ['', 'nghìn', 'triệu'];

    function docBaChuSo(so, docDayDu) {
        var tram = Math.floor(so / 100), chuc = Math.floor((so % 100) / 10), donVi = so % 10, phan = [];
        if (tram > 0 || docDayDu) { phan.push(CHU_SO[tram] + ' trăm'); }
        if (chuc === 0) {
            if (donVi > 0 && (tram > 0 || docDayDu)) { phan.push('lẻ'); }
        } else if (chuc === 1) {
            phan.push('mười');
        } else {
            phan.push(CHU_SO[chuc] + ' mươi');
        }
        if (donVi > 0) {
            if (donVi === 1 && chuc >= 2) { phan.push('mốt'); }
            else if (donVi === 5 && chuc >= 1) { phan.push('lăm'); }
            else if (donVi === 4 && chuc >= 2) { phan.push('tư'); }
            else { phan.push(CHU_SO[donVi]); }
        }
        return phan.join(' ');
    }

    function tenTy(viTri) { return new Array(Math.floor(viTri / 3) + 1).join('tỷ ').trim(); }

    function docSo(so) {
        if (so === 0) { return 'Không'; }
        var nhom = [], i, j, cacPhan = [];
        while (so > 0) { nhom.push(so % 1000); so = Math.floor(so / 1000); }
        for (i = nhom.length - 1; i >= 0; i--) {
            var giaTri = nhom[i];
            if (giaTri === 0) {
                if (i > 0 && i % 3 === 0) {
                    for (j = i + 1; j < nhom.length; j++) { if (nhom[j] !== 0) { cacPhan.push(tenTy(i)); break; } }
                }
                continue;
            }
            cacPhan.push(docBaChuSo(giaTri, i !== nhom.length - 1));
            if (TEN_NHOM[i % 3] !== '') { cacPhan.push(TEN_NHOM[i % 3]); }
            if (i > 0 && i % 3 === 0) { cacPhan.push(tenTy(i)); }
        }
        var chuoi = cacPhan.join(' ').replace(/\s+/g, ' ').trim();
        return chuoi.charAt(0).toUpperCase() + chuoi.slice(1);
    }

    function tienDongChan(so) { return docSo(so) + ' đồng chẵn./.'; }

    // ------------------------------------------------------------------ Định dạng / đọc số
    function dinhDangTien(so) {
        if (so === null || so === undefined || isNaN(so)) { return ''; }
        var am = so < 0, chuoi = String(Math.abs(so)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return (am ? '-' : '') + chuoi;
    }

    /** "6.600.000" -> 6600000; ô trống -> null; có ký tự lạ -> NaN. */
    function docTien(chuoi) {
        chuoi = String(chuoi || '').replace(/\s+/g, '');
        if (chuoi === '') { return null; }
        if (/^\d+$/.test(chuoi) || /^\d{1,3}([.,])\d{3}(\1\d{3})*$/.test(chuoi)) {
            return parseInt(chuoi.replace(/[.,]/g, ''), 10);
        }
        return NaN;
    }

    /** "20" / "2,5" / "5%" -> phần vạn (2000 / 250 / 500); trống -> null; sai -> NaN. */
    function docTyLe(chuoi) {
        chuoi = String(chuoi || '').replace(/[%\s]/g, '').replace(',', '.');
        if (chuoi === '') { return null; }
        var m = /^(\d{1,3})(?:\.(\d{1,2}))?$/.exec(chuoi);
        if (!m) { return NaN; }
        var phanVan = parseInt(m[1], 10) * 100 + (m[2] ? parseInt((m[2] + '0').slice(0, 2), 10) : 0);
        return phanVan > 10000 ? NaN : phanVan;
    }

    /** Tiền × tỷ lệ (phần vạn), làm tròn từ 0,5 đồng trở lên — giống TinhToanThanhToan::nhanTyLe(). */
    function nhanTyLe(tien, phanVan) { return Math.floor((tien * phanVan + 5000) / 10000); }

    // ------------------------------------------------------------------ Tính xem trước
    function giaTri($o) { return $o.length ? $o.val() : ''; }

    function ghi($noi, so) { $noi.text(so === null || isNaN(so) ? '' : dinhDangTien(so)); }

    function tinhLai() {
        var $f = $('#form-thanh-toan');
        if (!$f.length) { return; }
        var tongHocPhi = parseInt($f.data('tong-hoc-phi'), 10) || 0;
        var soSinhVien = parseInt($f.data('so-sinh-vien'), 10) || 0;

        // Bảng 1
        var tyLeDonVi = docTyLe(giaTri($f.find('[name="ty_le_don_vi"]')));
        var dinhMuc = docTien(giaTri($f.find('[name="dinh_muc_nhan_su"]')));
        var mucChiDonVi = (tyLeDonVi === null || isNaN(tyLeDonVi)) ? null : nhanTyLe(tongHocPhi, tyLeDonVi);
        var mucChiNhanSu = (dinhMuc === null || isNaN(dinhMuc)) ? null : soSinhVien * dinhMuc;
        var conLai = (mucChiDonVi === null || mucChiNhanSu === null) ? null : mucChiDonVi - mucChiNhanSu;

        $('.js-muc-chi-don-vi').each(function () { ghi($(this), mucChiDonVi); });
        $('.js-muc-chi-nhan-su').each(function () { ghi($(this), mucChiNhanSu); });
        $('.js-muc-chi-con-lai').each(function () { ghi($(this), conLai); });
        $('.js-dinh-muc-tieu-de').text(dinhMuc === null || isNaN(dinhMuc) ? '...' : dinhDangTien(dinhMuc));
        $('.js-bang-chu-1').text(conLai !== null && conLai >= 0 ? tienDongChan(conLai) : '');
        $('.js-con-lai-am').toggleClass('hidden', !(conLai !== null && conLai < 0));

        // Bảng 2 - phần I
        var tyLeQuanLy = docTyLe(giaTri($f.find('[name="ty_le_quan_ly"]')));
        var tongQuanLy = (tyLeQuanLy === null || isNaN(tyLeQuanLy)) ? null : nhanTyLe(tongHocPhi, tyLeQuanLy);
        var daPhanBo = 0;
        $('#bang-quan-ly tbody tr.dong-nguoi-nhan').each(function () {
            var v = docTien($(this).find('.js-so-tien').val());
            if (v !== null && !isNaN(v)) { daPhanBo += v; }
        });
        ghi($('.js-tong-quan-ly'), tongQuanLy);
        $('.js-ty-le-quan-ly-hien').text(tyLeQuanLy === null || isNaN(tyLeQuanLy) ? '' : (tyLeQuanLy / 100).toString().replace('.', ',') + '%');
        ghi($('.js-da-phan-bo'), daPhanBo);
        var chuaPhanBo = tongQuanLy === null ? null : tongQuanLy - daPhanBo;
        ghi($('.js-chua-phan-bo'), chuaPhanBo);
        $('.js-trang-thai-phan-bo')
            .toggleClass('text-green', chuaPhanBo === 0)
            .toggleClass('text-red', chuaPhanBo !== null && chuaPhanBo !== 0);

        // Bảng 2 - phần II
        var tongTuVan = 0;
        $('#bang-tu-van tbody tr.dong-nguoi-nhan').each(function () {
            var dm = docTien($(this).find('.js-dinh-muc').val());
            var sl = docTien($(this).find('.js-so-luong').val());
            var tt = (dm === null || sl === null || isNaN(dm) || isNaN(sl)) ? null : dm * sl;
            ghi($(this).find('.js-thanh-tien'), tt);
            if (tt !== null) { tongTuVan += tt; }
        });
        ghi($('.js-tong-tu-van'), tongTuVan);
        var tongCong2 = (tongQuanLy || 0) + tongTuVan;
        ghi($('.js-tong-cong-2'), tongCong2);
        $('.js-bang-chu-2').text(tienDongChan(tongCong2));

        // Bảng 3
        var tong3 = 0, thue3 = 0, thucNhan3 = 0;
        $('#bang-bo-sung tbody tr.dong-nguoi-nhan').each(function () {
            var dm = docTien($(this).find('.js-dinh-muc').val());
            var sl = docTien($(this).find('.js-so-luong').val());
            var thue = docTien($(this).find('.js-thue').val()) || 0;
            var tt = (dm === null || sl === null || isNaN(dm) || isNaN(sl)) ? null : dm * sl;
            var nhan = tt === null ? null : tt - (isNaN(thue) ? 0 : thue);
            ghi($(this).find('.js-thanh-tien'), tt);
            ghi($(this).find('.js-thuc-nhan'), nhan);
            if (tt !== null) { tong3 += tt; thucNhan3 += nhan; }
            if (!isNaN(thue)) { thue3 += thue; }
        });
        ghi($('.js-tong-3'), tong3);
        ghi($('.js-thue-3'), thue3);
        ghi($('.js-thuc-nhan-3'), thucNhan3);
        $('.js-bang-chu-3').text(thucNhan3 >= 0 ? tienDongChan(thucNhan3) : '');

        // Các ô nhắc lại thông tin chung
        $('.js-nhac-ten-dvlk').text(giaTri($f.find('[name="ten_dvlk"]')));
        $('.js-nhac-noi-dung').text(giaTri($f.find('[name="noi_dung_cong_viec"]')));
        $('.js-nhac-khoa').text(giaTri($f.find('[name="khoa_tuyen_sinh"]')));
    }

    // ------------------------------------------------------------------ Thêm / xóa dòng
    function danhSoThuTu($tbody) {
        $tbody.find('tr.dong-nguoi-nhan').each(function (i) { $(this).find('.js-tt').text(i + 1); });
        $tbody.find('tr.dong-trong').toggleClass('hidden', $tbody.find('tr.dong-nguoi-nhan').length > 0);
    }

    function themDong(loai) {
        var $tbody = $('#bang-' + loai.replace('_', '-') + ' tbody');
        var chiSo = parseInt($tbody.attr('data-chi-so-tiep'), 10) || 0;
        var html = $('#mau-dong-' + loai).html().replace(/__i__/g, String(chiSo));
        $tbody.attr('data-chi-so-tiep', chiSo + 1);
        $tbody.append(html);
        danhSoThuTu($tbody);
        tinhLai();
        $tbody.find('tr.dong-nguoi-nhan').last().find('input').first().focus();
    }

    // ------------------------------------------------------------------ Khởi động
    $(function () {
        var $f = $('#form-thanh-toan');
        var daSua = false;

        // Mở đúng tab theo #hash trên URL (vd #bang-3 sau khi tạo bảng bổ sung)
        if (window.location.hash) {
            var nutTab = document.querySelector('.nav-tabs [data-bs-target="' + window.location.hash + '"]');
            if (nutTab) { bootstrap.Tab.getOrCreateInstance(nutTab).show(); }
        }
        $('.nav-tabs [data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
            if (window.history.replaceState) { window.history.replaceState(null, '', e.target.getAttribute('data-bs-target')); }
        });

        $(document).on('click', '.js-them-dong', function () { themDong($(this).data('loai')); daSua = true; });
        $(document).on('click', '.js-xoa-dong', function () {
            var $tbody = $(this).closest('tbody');
            $(this).closest('tr').remove();
            danhSoThuTu($tbody);
            tinhLai();
            daSua = true;
        });

        // Định dạng ô tiền khi rời ô
        $(document).on('blur', 'input.o-tien', function () {
            var v = docTien($(this).val());
            if (v !== null && !isNaN(v)) { $(this).val(dinhDangTien(v)); }
        });

        $f.on('input change', 'input, select, textarea', function () { daSua = true; tinhLai(); });

        // Không cho phím Enter tự gửi form (tránh bấm nhầm nút khác)
        $f.on('keydown', 'input', function (e) { if (e.key === 'Enter') { e.preventDefault(); } });

        // Xác nhận các thao tác quan trọng: do public/js/app.js lo (hộp xác nhận chung của hệ thống, đọc data-xac-nhan trên nút)

        // Gửi form chính: không hỏi "rời trang"
        $f.on('submit', function () { daSua = false; });

        // Nhập lại danh sách / xóa: cảnh báo nếu đang có thay đổi chưa lưu
        $('#form-nhap-lai, #form-xoa').on('submit', function (e) {
            if (daSua && !window.confirm('Các thay đổi chưa lưu ở các bảng sẽ bị mất. Tiếp tục?')) { e.preventDefault(); return; }
            daSua = false;
        });

        $(window).on('beforeunload', function () { if (daSua) { return 'Có thay đổi chưa lưu.'; } });

        $('table tbody').each(function () { danhSoThuTu($(this)); });
        tinhLai();
    });

    // Cho phép kiểm thử bằng Node (xem tests/standalone/kiem_tra_js.js)
    window.TuyenSinh = { docSo: docSo, tienDongChan: tienDongChan, docTien: docTien, docTyLe: docTyLe, nhanTyLe: nhanTyLe, dinhDangTien: dinhDangTien };
})(window, window.jQuery);
