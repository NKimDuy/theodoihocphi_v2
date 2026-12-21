{{-- Một dòng bảng 3 (bảng thanh toán bổ sung). --}}
@php $loi = fn ($o) => $errors->has("bo_sung.$i.$o") ? 'has-error' : ''; @endphp
<tr class="dong-nguoi-nhan">
    <td class="text-center js-tt"></td>
    <td class="{{ $loi('ho_ten') }}"><input type="text" name="bo_sung[{{ $i }}][ho_ten]" class="form-control form-control-sm" maxlength="100" value="{{ $d['ho_ten'] ?? '' }}"></td>
    <td class="{{ $loi('cccd') }}"><input type="text" name="bo_sung[{{ $i }}][cccd]" class="form-control form-control-sm" maxlength="12" value="{{ $d['cccd'] ?? '' }}"></td>
    <td class="{{ $loi('mst') }}"><input type="text" name="bo_sung[{{ $i }}][mst]" class="form-control form-control-sm" maxlength="20" value="{{ $d['mst'] ?? '' }}"></td>
    <td class="{{ $loi('noi_dung_cong_viec') }}"><input type="text" name="bo_sung[{{ $i }}][noi_dung_cong_viec]" class="form-control form-control-sm" maxlength="255" value="{{ $d['noi_dung_cong_viec'] ?? '' }}"></td>
    <td class="{{ $loi('dinh_muc') }}"><input type="text" name="bo_sung[{{ $i }}][dinh_muc]" class="form-control form-control-sm text-end o-tien js-dinh-muc" value="{{ $hienTien($d['dinh_muc'] ?? '') }}"></td>
    <td class="{{ $loi('so_luong_sv') }}" style="min-width:70px"><input type="text" name="bo_sung[{{ $i }}][so_luong_sv]" class="form-control form-control-sm text-center js-so-luong" value="{{ $d['so_luong_sv'] ?? '' }}"></td>
    <td class="o-tu-dong text-end js-thanh-tien"></td>
    <td class="{{ $loi('thue_tncn') }}"><input type="text" name="bo_sung[{{ $i }}][thue_tncn]" class="form-control form-control-sm text-end o-tien js-thue" value="{{ $hienTien($d['thue_tncn'] ?? '') }}"></td>
    <td class="o-tu-dong text-end js-thuc-nhan"></td>
    <td class="{{ $loi('ngan_hang') }}"><input type="text" name="bo_sung[{{ $i }}][ngan_hang]" class="form-control form-control-sm" maxlength="255" value="{{ $d['ngan_hang'] ?? '' }}"></td>
    <td class="{{ $loi('so_tai_khoan') }}"><input type="text" name="bo_sung[{{ $i }}][so_tai_khoan]" class="form-control form-control-sm" maxlength="30" value="{{ $d['so_tai_khoan'] ?? '' }}"></td>
    <td class="text-center"><button type="button" class="btn btn-xs btn-danger js-xoa-dong" title="Xóa dòng"><i class="bi bi-x-lg"></i></button></td>
</tr>
