{{-- Một dòng bảng 2 - phần I (mức chi phí quản lý). $i: chỉ số dòng, $d: dữ liệu dòng. --}}
@php $loi = fn ($o) => $errors->has("quan_ly.$i.$o") ? 'has-error' : ''; @endphp
<tr class="dong-nguoi-nhan">
    <td class="text-center js-tt"></td>
    <td class="{{ $loi('ho_ten') }}"><input type="text" name="quan_ly[{{ $i }}][ho_ten]" class="form-control form-control-sm" maxlength="100" value="{{ $d['ho_ten'] ?? '' }}"></td>
    <td class="{{ $loi('cccd') }}"><input type="text" name="quan_ly[{{ $i }}][cccd]" class="form-control form-control-sm" maxlength="12" value="{{ $d['cccd'] ?? '' }}"></td>
    <td class="{{ $loi('mst') }}"><input type="text" name="quan_ly[{{ $i }}][mst]" class="form-control form-control-sm" maxlength="20" value="{{ $d['mst'] ?? '' }}"></td>
    <td class="{{ $loi('chuc_vu') }}"><input type="text" name="quan_ly[{{ $i }}][chuc_vu]" class="form-control form-control-sm" maxlength="255" value="{{ $d['chuc_vu'] ?? '' }}"></td>
    <td class="{{ $loi('so_tien') }}"><input type="text" name="quan_ly[{{ $i }}][so_tien]" class="form-control form-control-sm text-end o-tien js-so-tien" value="{{ $hienTien($d['so_tien'] ?? '') }}"></td>
    <td class="{{ $loi('ngan_hang') }}"><input type="text" name="quan_ly[{{ $i }}][ngan_hang]" class="form-control form-control-sm" maxlength="255" value="{{ $d['ngan_hang'] ?? '' }}"></td>
    <td class="{{ $loi('so_tai_khoan') }}"><input type="text" name="quan_ly[{{ $i }}][so_tai_khoan]" class="form-control form-control-sm" maxlength="30" value="{{ $d['so_tai_khoan'] ?? '' }}"></td>
    <td class="text-center"><button type="button" class="btn btn-xs btn-danger js-xoa-dong" title="Xóa dòng"><i class="bi bi-x-lg"></i></button></td>
</tr>
