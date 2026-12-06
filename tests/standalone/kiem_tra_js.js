/**
 * Đối chiếu hàm đọc số thành chữ / đọc tiền / tỷ lệ của public/js/tuyen-sinh.js với bản PHP.
 * Chạy: php tests/standalone/sinh_mau_so.php > /tmp/mau.json && node tests/standalone/kiem_tra_js.js /tmp/mau.json
 */
const fs = require('fs');
const path = require('path');

// Giả lập window + jQuery tối thiểu để nạp file trình duyệt trong Node
global.window = { location: { hash: '' }, history: {} };
const $ = function () { return { on() {}, each() {}, length: 0 }; };
global.window.jQuery = $;
eval(fs.readFileSync(path.join(__dirname, '../../public/js/tuyen-sinh.js'), 'utf8'));

const TS = global.window.TuyenSinh;
const mau = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
let dat = 0, truot = 0;
for (const [so, chu] of Object.entries(mau.doc_so)) {
    const kq = TS.tienDongChan(Number(so));
    if (kq === chu) { dat++; } else { truot++; console.log('TRƯỢT', so, '\n  PHP:', chu, '\n  JS: ', kq); }
}
for (const [tien, phanVan, mongDoi] of mau.nhan_ty_le) {
    if (TS.nhanTyLe(tien, phanVan) === mongDoi) { dat++; } else { truot++; console.log('TRƯỢT nhanTyLe', tien, phanVan); }
}
const thu = [['6.600.000', 6600000], ['6,600,000', 6600000], ['6600000', 6600000], ['', null], ['1,5', NaN], ['6.60.000', NaN]];
for (const [vao, ra] of thu) {
    const kq = TS.docTien(vao);
    if (Object.is(kq, ra)) { dat++; } else { truot++; console.log('TRƯỢT docTien', vao, kq); }
}
const tyLe = [['20', 2000], ['2,5', 250], ['5%', 500], ['12.34', 1234], ['101', NaN], ['', null]];
for (const [vao, ra] of tyLe) {
    const kq = TS.docTyLe(vao);
    if (Object.is(kq, ra)) { dat++; } else { truot++; console.log('TRƯỢT docTyLe', vao, kq); }
}
console.log(`JS - Đạt: ${dat} | Trượt: ${truot}`);
process.exit(truot ? 1 : 0);
