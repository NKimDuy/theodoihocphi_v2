<?php

namespace Tests\Feature;

use App\Enums\TrangThaiThanhToan;
use App\Models\SinhVienTuyenSinh;
use App\Models\ThanhToanTuyenSinh;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

/**
 * Kiểm thử toàn bộ luồng: import danh sách -> nhập 3 bảng -> hoàn tất -> đã thanh toán -> xuất file.
 * Số tiền dùng đúng số liệu 3 bảng mẫu; họ tên, CCCD, tài khoản là dữ liệu GIẢ (không dùng thông tin cá nhân thật).
 */
class QuyetToanTuyenSinhTest extends TestCase
{
    use RefreshDatabase;

    private const FILE_THU = __DIR__.'/../Fixtures/DS_SV_tuyen_sinh_du_lieu_thu.xlsx';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.ou_api.gia_lap' => true]);
        $this->actingAs(User::factory()->create());
    }

    private function fileThu(?string $duongDan = null): UploadedFile
    {
        return new UploadedFile($duongDan ?? self::FILE_THU, 'DS_SV_thu.xlsx', null, null, true);
    }

    private function taoBang(): ThanhToanTuyenSinh
    {
        $this->post(route('tuyen-sinh.store'), ['ma_dvlk' => 'GL01', 'file_danh_sach' => $this->fileThu()])
            ->assertRedirect();

        return ThanhToanTuyenSinh::latest('id')->firstOrFail();
    }

    /** Dữ liệu form đầy đủ, khớp số liệu 3 bảng mẫu. */
    private function duLieuDayDu(array $ghiDe = []): array
    {
        $nguoi = fn ($ten, $cccd, $chucVu, $them) => array_merge([
            'ho_ten' => $ten, 'cccd' => $cccd, 'mst' => $cccd, 'chuc_vu' => $chucVu,
            'ngan_hang' => 'Ngân hàng thử - CN Bà Rịa', 'so_tai_khoan' => '0123456789',
        ], $them);

        return array_merge([
            'hanh_dong' => 'luu',
            'ten_dvlk' => 'Trung tâm Giáo dục thường xuyên tỉnh Bà Rịa - Vũng Tàu',
            'noi_dung_cong_viec' => 'Phí tuyển sinh',
            'nguon_kinh_phi' => 'Kinh phí trường',
            'thoi_gian_tuyen_sinh' => 'Tháng 07/2025 đến tháng 04/2026',
            'khoa_tuyen_sinh' => 'Đợt 1 NH 2025-2026, 04/2025, 01/2026',
            'so_hop_dong' => '596/HĐ-ĐHM',
            'ngay_hop_dong' => '2023-12-29',
            'mst' => '3502403343',
            'ty_le_don_vi' => '20',
            'dinh_muc_nhan_su' => '300.000',
            'ngan_hang' => 'BIDV - Chi nhánh Bà Rịa',
            'so_tai_khoan' => '7610000001',
            'ty_le_quan_ly' => '5',
            'ngay_lap' => '2026-09-07',
            'ky_ban_giam_hieu' => '', 'ky_phu_trach_ke_toan' => '', 'ky_lanh_dao_don_vi' => '', 'ky_nguoi_lap_bang' => 'Người lập thử',
            'quan_ly' => [
                $nguoi('Nguyễn Văn A', '042075000001', 'Giám đốc', ['so_tien' => '1.800.000']),
                $nguoi('Nguyễn Văn B', '077070000002', 'Phó Giám đốc', ['so_tien' => '1.800.000']),
                $nguoi('Nguyễn Thị C', '060171000003', 'P. Tổ trưởng Tổ liên kết đào tạo', ['so_tien' => '1.701.000']),
                $nguoi('Nguyễn Thị D', '077190000004', 'Phụ trách Kế toán', ['so_tien' => '600.000']),
            ],
            'tu_van' => [
                $nguoi('Nguyễn Thị D', '077190000004', 'Phụ trách Kế toán', ['dinh_muc' => '300.000', 'so_luong_sv' => '1']),
                $nguoi('Lê Thị E', '077188000005', 'Nhân viên - Hỗ trợ tuyển sinh', ['dinh_muc' => '300.000', 'so_luong_sv' => '6']),
            ],
            'bo_sung' => [
                $nguoi('Nguyễn Văn F', '082093000006', null, ['noi_dung_cong_viec' => 'Phụ trách tư vấn tuyển sinh',
                    'dinh_muc' => '300.000', 'so_luong_sv' => '6', 'thue_tncn' => '0']),
            ],
        ], $ghiDe);
    }

    public function test_chua_dang_nhap_thi_chuyen_ve_trang_dang_nhap(): void
    {
        auth()->logout();
        $this->get(route('tuyen-sinh.index'))->assertRedirect(route('login'));
    }

    public function test_cac_man_hinh_hien_thi_duoc_o_moi_trang_thai(): void
    {
        $this->get(route('tuyen-sinh.index'))->assertOk()->assertSee('Chưa có bảng thanh toán nào.');
        $this->get(route('tuyen-sinh.create'))->assertOk()->assertSee('Trung tâm Giáo dục thường xuyên tỉnh Bà Rịa - Vũng Tàu');

        $tt = $this->taoBang();
        $this->get(route('tuyen-sinh.show', $tt))->assertOk()->assertSee('Cần bổ sung trước khi');
        $this->get(route('tuyen-sinh.index'))->assertOk()->assertSee('Nhập thông tin ban đầu');

        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'tao_bang_bo_sung']));
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'hoan_tat']));
        $this->get(route('tuyen-sinh.show', $tt))->assertOk()
            ->assertSee('Lưu và xác nhận đã hoàn thành thanh toán')
            ->assertSee('Mười bảy triệu chín trăm lẻ bốn nghìn đồng chẵn./.');

        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'da_thanh_toan']));
        $this->get(route('tuyen-sinh.show', $tt))->assertOk()->assertSee('Bảng đã khóa');
        $this->get(route('tuyen-sinh.index'))->assertOk()->assertSee('Đã hoàn thành thanh toán');

        auth()->logout();
        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập');
    }

    public function test_tai_file_mau(): void
    {
        $this->get(route('tuyen-sinh.file-mau'))->assertOk()->assertDownload('Mau_DS_SV_tuyen_sinh.xlsx');
    }

    public function test_tao_moi_tu_file_du_lieu_thu(): void
    {
        $tt = $this->taoBang();

        $this->assertSame('GL01', $tt->ma_dvlk);
        $this->assertSame(19, $tt->tong_so_sinh_vien);
        $this->assertSame(118020000, $tt->tong_hoc_phi);
        $this->assertSame(TrangThaiThanhToan::NhapThongTin, $tt->trang_thai);
        $this->assertSame(300000, $tt->dinh_muc_nhan_su);
        $this->assertSame('Tháng 07/2025 đến tháng 04/2026', $tt->thoi_gian_tuyen_sinh);
        $this->assertSame(19, $tt->sinhVien()->count());
        $this->get(route('tuyen-sinh.show', $tt))->assertOk()->assertSee('Trần Văn')->assertSee('118.020.000');
    }

    public function test_khong_cho_mot_sinh_vien_duoc_thanh_toan_hai_lan(): void
    {
        $this->taoBang();

        $this->post(route('tuyen-sinh.store'), ['ma_dvlk' => 'GL02', 'file_danh_sach' => $this->fileThu()])
            ->assertRedirect()
            ->assertSessionHas('ket_qua_import', fn ($kq) => $kq['tong_loi'] === 19
                && str_contains($kq['loi'][0]['noi_dung'], 'chỉ được thanh toán tiền tuyển sinh một lần'));

        $this->assertSame(1, ThanhToanTuyenSinh::count());
        $this->assertSame(19, SinhVienTuyenSinh::count());
    }

    public function test_file_co_loi_thi_khong_luu_gi(): void
    {
        $book = IOFactory::load(self::FILE_THU);
        $book->getSheet(0)->setCellValue('I10', 'sáu triệu'); // học phí không phải số
        $book->getSheet(0)->setCellValue('G11', '81251013TPE1'); // trùng MSSV dòng 9
        $tam = tempnam(sys_get_temp_dir(), 'loi').'.xlsx';
        IOFactory::createWriter($book, 'Xlsx')->save($tam);

        $this->post(route('tuyen-sinh.store'), ['ma_dvlk' => 'GL01', 'file_danh_sach' => $this->fileThu($tam)])
            ->assertRedirect()
            ->assertSessionHas('ket_qua_import', fn ($kq) => $kq['tong_loi'] === 2);

        $this->assertSame(0, ThanhToanTuyenSinh::count());
        @unlink($tam);
    }

    public function test_nhap_du_3_bang_hoan_tat_va_so_lieu_dung_mau(): void
    {
        $tt = $this->taoBang();

        // Tạo bảng bổ sung (chỉ ở bước nhập ban đầu), rồi lưu đầy đủ và hoàn tất
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'tao_bang_bo_sung']))->assertRedirect();
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'hoan_tat']))
            ->assertSessionHas('thanh_cong');

        $tt->refresh();
        $this->assertSame(TrangThaiThanhToan::HoanTatGui, $tt->trang_thai);
        $this->assertSame(2000, $tt->ty_le_don_vi);
        $this->assertSame(500, $tt->ty_le_quan_ly);

        $kq = $tt->ketQuaTinhToan();
        $this->assertSame(23604000, $kq['bang1']['muc_chi_don_vi']);
        $this->assertSame(5700000, $kq['bang1']['muc_chi_nhan_su']);
        $this->assertSame(17904000, $kq['bang1']['muc_chi_con_lai']);
        $this->assertSame(5901000, $kq['bang2']['tong_quan_ly']);
        $this->assertSame(2100000, $kq['bang2']['tong_tu_van']);
        $this->assertSame(8001000, $kq['bang2']['tong_cong']);
        $this->assertSame(1800000, $kq['bang3']['tong_thuc_nhan']);
        $this->assertSame('(Căn cứ Hợp đồng số 596/HĐ-ĐHM ngày 29/12/2023)', $tt->tieuDeHopDong());
        $this->assertSame('Thời gian tuyển sinh: Tháng 07/2025 đến tháng 04/2026 (Đợt 1 NH 2025-2026, 04/2025, 01/2026)', $tt->tieuDeThoiGian());
    }

    public function test_hoan_tat_bi_chan_khi_thieu_thong_tin_nhung_van_luu_ban_nhap(): void
    {
        $tt = $this->taoBang();
        $duLieu = $this->duLieuDayDu(['hanh_dong' => 'hoan_tat', 'mst' => '']);
        unset($duLieu['bo_sung']);

        $this->put(route('tuyen-sinh.update', $tt), $duLieu)->assertSessionHas('loi');

        $tt->refresh();
        $this->assertSame(TrangThaiThanhToan::NhapThongTin, $tt->trang_thai);
        $this->assertSame('596/HĐ-ĐHM', $tt->so_hop_dong); // bản nháp vẫn được lưu
    }

    public function test_hoan_tat_bi_chan_khi_phan_bo_phan_I_lech(): void
    {
        $tt = $this->taoBang();
        $duLieu = $this->duLieuDayDu(['hanh_dong' => 'hoan_tat']);
        $duLieu['quan_ly'][3]['so_tien'] = '500.000';
        unset($duLieu['bo_sung']);

        $this->put(route('tuyen-sinh.update', $tt), $duLieu);

        $this->assertSame(TrangThaiThanhToan::NhapThongTin, $tt->refresh()->trang_thai);
    }

    public function test_sau_hoan_tat_van_sua_duoc_nhung_phai_du_thong_tin(): void
    {
        $tt = $this->taoBang();
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'hoan_tat', 'bo_sung' => []]));
        $this->assertSame(TrangThaiThanhToan::HoanTatGui, $tt->refresh()->trang_thai);

        // Sửa hợp lệ: được lưu
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['ky_ban_giam_hieu' => 'Họ tên BGH', 'bo_sung' => []]))
            ->assertSessionHas('thanh_cong');
        $this->assertSame('Họ tên BGH', $tt->refresh()->ky_ban_giam_hieu);

        // Sửa làm thiếu thông tin: bị từ chối, dữ liệu cũ giữ nguyên
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['mst' => '', 'ky_ban_giam_hieu' => 'Tên khác', 'bo_sung' => []]))
            ->assertSessionHasErrors('day_du');
        $tt->refresh();
        $this->assertSame('3502403343', $tt->mst);
        $this->assertSame('Họ tên BGH', $tt->ky_ban_giam_hieu);

        // Không được tạo bảng bổ sung sau khi hoàn tất
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'tao_bang_bo_sung', 'bo_sung' => []]))
            ->assertSessionHas('loi');
        $this->assertFalse($tt->refresh()->co_bang_bo_sung);

        // Không được nhập lại danh sách sau khi hoàn tất
        $this->post(route('tuyen-sinh.nhap-lai', $tt), ['file_danh_sach' => $this->fileThu()])->assertSessionHas('loi');
    }

    public function test_da_hoan_thanh_thanh_toan_thi_khoa(): void
    {
        $tt = $this->taoBang();
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'hoan_tat', 'bo_sung' => []]));
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'da_thanh_toan', 'bo_sung' => []]));

        $tt->refresh();
        $this->assertSame(TrangThaiThanhToan::DaThanhToan, $tt->trang_thai);
        $this->assertNotNull($tt->thanh_toan_luc);

        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['mst' => '0000000000', 'bo_sung' => []]))
            ->assertSessionHas('loi');
        $this->assertSame('3502403343', $tt->refresh()->mst);
        $this->delete(route('tuyen-sinh.destroy', $tt))->assertSessionHas('loi');
        $this->assertModelExists($tt);
    }

    public function test_kiem_tra_dinh_dang_cccd_va_so_tai_khoan(): void
    {
        $tt = $this->taoBang();
        $duLieu = $this->duLieuDayDu();
        $duLieu['quan_ly'][0]['cccd'] = '12345';
        $duLieu['quan_ly'][1]['so_tai_khoan'] = 'ABC';

        $this->put(route('tuyen-sinh.update', $tt), $duLieu)
            ->assertSessionHasErrors(['quan_ly.0.cccd', 'quan_ly.1.so_tai_khoan']);
    }

    public function test_dong_trong_bi_bo_qua(): void
    {
        $tt = $this->taoBang();
        $duLieu = $this->duLieuDayDu(['bo_sung' => []]);
        $duLieu['tu_van'][] = ['ho_ten' => '', 'dinh_muc' => '300.000', 'so_luong_sv' => ''];

        $this->put(route('tuyen-sinh.update', $tt), $duLieu)->assertSessionHasNoErrors();
        $this->assertSame(2, $tt->nguoiNhan()->where('loai', 'tu_van')->count());
    }

    public function test_nhap_lai_danh_sach_o_buoc_nhap_ban_dau(): void
    {
        $tt = $this->taoBang();
        $this->post(route('tuyen-sinh.nhap-lai', $tt), ['file_danh_sach' => $this->fileThu()])
            ->assertSessionHas('thanh_cong');
        $this->assertSame(19, $tt->refresh()->tong_so_sinh_vien);
    }

    public function test_xuat_pdf_va_excel(): void
    {
        $tt = $this->taoBang();
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu(['hanh_dong' => 'tao_bang_bo_sung']));
        $this->put(route('tuyen-sinh.update', $tt), $this->duLieuDayDu());

        foreach (['1', '2', '3', 'tat-ca'] as $bang) {
            $res = $this->get(route('tuyen-sinh.pdf', [$tt, $bang]));
            $res->assertOk();
            $this->assertStringStartsWith('%PDF', $res->getContent());
        }

        $res = $this->get(route('tuyen-sinh.excel', $tt));
        $res->assertOk();
        $file = $res->baseResponse->getFile()->getPathname();
        $book = IOFactory::load($file);

        $this->assertSame(['Bang 1 - Tong hop', 'Bang 2 - Chi tiet', 'Bang 3 - Bo sung', 'Danh sach SV'], $book->getSheetNames());
        $giaTri = [];
        foreach ($book->getSheet(0)->getRowIterator() as $dong) {
            foreach ($dong->getCellIterator() as $o) {
                $giaTri[] = (string) $o->getValue();
            }
        }
        $this->assertContains('17904000', $giaTri); // so sánh dạng chuỗi vì số đọc lại có thể là int hoặc float
        $this->assertContains('Tổng số tiền viết bằng chữ: Mười bảy triệu chín trăm lẻ bốn nghìn đồng chẵn./.', $giaTri);
        $this->assertContains('Thành phố Hồ Chí Minh, ngày 07 tháng 9 năm 2026', $giaTri);

        // CCCD giữ nguyên số 0 ở đầu (ghi dạng chữ)
        $giaTri2 = [];
        foreach ($book->getSheet(1)->getRowIterator() as $dong) {
            foreach ($dong->getCellIterator() as $o) {
                $giaTri2[] = (string) $o->getValue();
            }
        }
        $this->assertContains('042075000001', $giaTri2);
        $this->assertContains('8001000', $giaTri2);
    }

    public function test_xoa_o_buoc_nhap_ban_dau_giai_phong_mssv(): void
    {
        $tt = $this->taoBang();
        $this->delete(route('tuyen-sinh.destroy', $tt))->assertRedirect(route('tuyen-sinh.index'));
        $this->assertSame(0, SinhVienTuyenSinh::count());

        $this->taoBang(); // import lại được vì MSSV đã được giải phóng
        $this->assertSame(19, SinhVienTuyenSinh::count());
    }
}
