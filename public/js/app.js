/* Theo dõi học phí v2 – tương tác dùng chung (không cần thư viện ngoài Bootstrap) */
(function () {
  'use strict';

  const csrf = () => document.querySelector('meta[name="csrf-token"]').content;

  /* ---------- Nút "đang xử lý": khóa nút + vòng xoay, chặn bấm 2 lần ---------- */
  function khoaNut(form, nutBam) {
    // Nút bị khóa thì trình duyệt không gửi name/value của nút (vd hanh_dong=luu) → chép sang ô ẩn trước khi khóa.
    if (nutBam && nutBam.name && !form.querySelector('input[type="hidden"][data-tu-nut]')) {
      const an = document.createElement('input');
      an.type = 'hidden'; an.name = nutBam.name; an.value = nutBam.value; an.dataset.tuNut = '1';
      form.appendChild(an);
    }
    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(b => {
      b.disabled = true;
      b.classList.add('nut-dang-xu-ly');
    });
    const nut = nutBam || form.querySelector('button[type="submit"]');
    if (nut && !nut.dataset.goc) {
      nut.dataset.goc = nut.innerHTML;
      nut.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>' + (nut.dataset.chuDangXuLy || 'Đang xử lý…');
    }
  }

  document.addEventListener('submit', function (e) {
    const form = e.target;
    // Câu hỏi xác nhận đặt ở form, hoặc ở chính nút bấm (form có nhiều nút làm việc khác nhau)
    const nguon = (e.submitter && e.submitter.dataset.xacNhan) ? e.submitter : form;
    if (nguon.dataset.xacNhan && !form.dataset.daXacNhan) {
      e.preventDefault();
      hoiXacNhan(form, e.submitter, nguon);
      return;
    }
    if (form.dataset.khongKhoa === undefined) {
      khoaNut(form, e.submitter);
    }
  });

  /* ---------- Hộp xác nhận (có thể bắt buộc lý do) ---------- */
  function hoiXacNhan(form, nutBam, nguon) {
    nguon = nguon || form;
    const modalEl = document.getElementById('hop-xac-nhan');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalEl.querySelector('.modal-title').textContent = nguon.dataset.tieuDe || 'Xác nhận';
    modalEl.querySelector('.noi-dung').innerHTML = nguon.dataset.xacNhan;
    const khungLyDo = modalEl.querySelector('.khung-ly-do');
    const oLyDo = modalEl.querySelector('textarea');
    const canLyDo = nguon.dataset.lyDo !== undefined;
    khungLyDo.classList.toggle('d-none', !canLyDo);
    oLyDo.value = '';
    oLyDo.classList.remove('is-invalid');
    const nutDongY = modalEl.querySelector('.nut-dong-y');
    nutDongY.className = 'btn nut-dong-y ' + (nguon.dataset.mauNut || 'btn-primary');
    nutDongY.textContent = nguon.dataset.chuNut || 'Đồng ý';
    nutDongY.onclick = function () {
      if (canLyDo && oLyDo.value.trim() === '') {
        oLyDo.classList.add('is-invalid');
        oLyDo.focus();
        return;
      }
      if (canLyDo) {
        let an = form.querySelector('input[name="ly_do"]');
        if (!an) { an = document.createElement('input'); an.type = 'hidden'; an.name = 'ly_do'; form.appendChild(an); }
        an.value = oLyDo.value.trim();
      }
      form.dataset.daXacNhan = '1';
      modal.hide();
      khoaNut(form, nutBam);
      form.submit();
      setTimeout(() => { delete form.dataset.daXacNhan; }, 3000);
    };
    modal.show();
    if (canLyDo) setTimeout(() => oLyDo.focus(), 300);
  }

  /* ---------- Thông báo nổi (toast) ---------- */
  window.thongBao = function (noiDung, loai = 'success') {
    const khung = document.getElementById('khung-toast');
    const el = document.createElement('div');
    el.className = 'toast align-items-center text-bg-' + loai + ' border-0';
    el.setAttribute('role', 'alert');
    el.innerHTML = '<div class="d-flex"><div class="toast-body"></div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
    el.querySelector('.toast-body').textContent = noiDung;
    khung.appendChild(el);
    new bootstrap.Toast(el, { delay: loai === 'danger' ? 9000 : 4500 }).show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
  };

  /* ---------- Tìm nhanh trong bảng ---------- */
  document.addEventListener('input', function (e) {
    const o = e.target.closest('[data-loc-bang]');
    if (!o) return;
    const bang = document.querySelector(o.dataset.locBang);
    if (!bang) return;
    const tu = o.value.trim().toLowerCase();
    let hien = 0;
    bang.querySelectorAll('tbody tr').forEach(tr => {
      const ok = tu === '' || tr.textContent.toLowerCase().includes(tu);
      tr.classList.toggle('d-none', !ok);
      if (ok) hien++;
    });
    const dem = document.querySelector(o.dataset.demKetQua || '#__khong');
    if (dem) dem.textContent = hien;
  });

  /* ---------- Định dạng tiền khi gõ: data-o-tien ---------- */
  document.addEventListener('input', function (e) {
    const o = e.target.closest('[data-o-tien]');
    if (!o) return;
    const am = o.value.trim().startsWith('-');
    const so = o.value.replace(/[^\d]/g, '');
    o.value = (am ? '-' : '') + (so ? Number(so).toLocaleString('vi-VN') : '');
  });

  /* ---------- Tiến trình thật: gọi từng phần, thử lại, rồi gửi form ---------- */
  window.TienTrinh = {
    async chay(cauHinh) {
      const modalEl = document.getElementById('hop-tien-trinh');
      const modal = bootstrap.Modal.getOrCreateInstance(modalEl, { backdrop: 'static', keyboard: false });
      const thanh = modalEl.querySelector('.progress-bar');
      const chu = modalEl.querySelector('.chu-tien-trinh');
      const nhatKy = modalEl.querySelector('.tien-trinh-nhat-ky');
      const nutThuLai = modalEl.querySelector('.nut-thu-lai');
      const nutDong = modalEl.querySelector('.nut-dong');
      nhatKy.innerHTML = '';
      nutThuLai.classList.add('d-none');
      nutDong.classList.add('d-none');
      modalEl.querySelector('.modal-title').textContent = cauHinh.tieuDe || 'Đang lấy dữ liệu từ API của Trường';
      modal.show();

      const phan = cauHinh.phan;
      let i = cauHinh.batDau || 0;
      const capNhat = () => {
        const pt = Math.round((i / phan.length) * 100);
        thanh.style.width = pt + '%';
        thanh.textContent = pt + '%';
      };
      capNhat();

      for (; i < phan.length; i++) {
        const p = phan[i];
        chu.textContent = 'Đang lấy ' + p.nhan + ' (' + (i + 1) + '/' + phan.length + ')…';
        let ok = false, loi = '';
        for (let lan = 1; lan <= 3 && !ok; lan++) {
          try {
            const r = await fetch(cauHinh.url, {
              method: 'POST',
              headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf() },
              body: JSON.stringify(Object.assign({}, cauHinh.duLieu, p.thamSo))
            });
            const j = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(j.message || ('Lỗi ' + r.status));
            nhatKy.insertAdjacentHTML('beforeend', '<div class="text-success"><i class="bi bi-check2"></i> ' + p.nhan + ': ' + j.so_hoa_don + ' hóa đơn</div>');
            ok = true;
          } catch (err) {
            loi = err.message;
            if (lan < 3) {
              nhatKy.insertAdjacentHTML('beforeend', '<div class="text-warning"><i class="bi bi-arrow-repeat"></i> ' + p.nhan + ': lỗi, thử lại lần ' + (lan + 1) + '…</div>');
              await new Promise(res => setTimeout(res, 1200 * lan));
            }
          }
        }
        nhatKy.scrollTop = nhatKy.scrollHeight;
        if (!ok) {
          chu.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle"></i> Không lấy được ' + p.nhan + ': ' + loi + '</span><br><small>Phiếu chưa được tính, để không thiếu tiền của tháng này.</small>';
          nutThuLai.classList.remove('d-none');
          nutDong.classList.remove('d-none');
          nutThuLai.onclick = () => window.TienTrinh.chay(Object.assign({}, cauHinh, { batDau: i }));
          return;
        }
        capNhat();
      }
      i = phan.length; capNhat();
      chu.textContent = 'Đã lấy đủ dữ liệu. Đang tính…';
      document.getElementById(cauHinh.formXong).submit();
    }
  };

  /* ---------- Khởi tạo ---------- */
  document.addEventListener('DOMContentLoaded', function () {
    if (window.TomSelect) {
      document.querySelectorAll('select.chon-tim').forEach(el => new TomSelect(el, { maxOptions: 500, allowEmptyOption: true }));
    }
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
    // Giữ tab đang mở khi tải lại trang.
    const tabKhoa = 'tab:' + location.pathname;
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(t => t.addEventListener('shown.bs.tab', e => sessionStorage.setItem(tabKhoa, e.target.dataset.bsTarget)));
    const daMo = sessionStorage.getItem(tabKhoa);
    if (daMo) { const t = document.querySelector('[data-bs-target="' + daMo + '"]'); if (t) bootstrap.Tab.getOrCreateInstance(t).show(); }
  });
})();
