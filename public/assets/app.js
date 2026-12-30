// Semua halaman tetap berfungsi tanpa JavaScript; berkas ini hanya menambah kenyamanan.
(() => {
  const $ = (s, el = document) => el.querySelector(s), $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const rupiah = n => 'Rp' + n.toLocaleString('id-ID');

  // Poster yang gagal dimuat diganti judul film yang ada di belakangnya.
  $$('.poster img').forEach(img => {
    const drop = () => img.remove();
    img.complete && !img.naturalWidth ? drop() : img.addEventListener('error', drop);
  });

  // Cegah klik ganda. Server tetap menjadi penjaga utama.
  addEventListener('submit', e => {
    if (e.target.dataset.confirm && !confirm(e.target.dataset.confirm)) return e.preventDefault();
    if (e.defaultPrevented || e.target.method !== 'post') return;
    const id = e.target.id;
    const buttons = [...$$('button', e.target), ...(id ? $$(`button[form="${id}"]`) : [])];
    setTimeout(() => buttons.forEach(b => b.disabled = true));
  });
  // Kembali dari halaman lain: kursi dan pembayaran harus segar, halaman lain cukup dipulihkan.
  addEventListener('pageshow', e => {
    if (!e.persisted) return;
    if ($('#reserve-form, #countdown')) return location.reload();
    $$('button:disabled').forEach(b => b.disabled = false);
    $$('.film .poster').forEach(p => p.style.viewTransitionName = '');
  });

  // Poster yang diklik bergerak menjadi poster di halaman film.
  $$('a.film').forEach(a => a.addEventListener('click', () => {
    const top = $('.film-top .poster'); if (top) top.style.viewTransitionName = 'none';
    $('.poster', a).style.viewTransitionName = 'poster';
  }));

  // Film pilihan di beranda.
  const picks = $$('.pick');
  picks.forEach(p => p.addEventListener('click', () => {
    picks.forEach(x => x.setAttribute('aria-pressed', x === p));
    $$('.slide').forEach(s => { s.hidden = s.id !== p.getAttribute('aria-controls'); if (!s.hidden) $('.hero').style.setProperty('--tone', s.dataset.tone); });
  }));

  // Di layar sempit, geser daftar hari dan genre sampai pilihan aktif terlihat.
  $$('.genres [aria-current], .picker [aria-current]').forEach(a => { a.parentElement.scrollLeft = a.offsetLeft - a.parentElement.offsetLeft - 60; });

  // Kecilkan poster di browser supaya lolos batas unggah server.
  $$('input[data-shrink]').forEach(input => input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file || file.size < 900e3 || !window.DataTransfer) return;
    try {
      const img = new Image(); img.src = URL.createObjectURL(file); await img.decode();
      const k = Math.min(1, 1500 / img.naturalHeight), c = document.createElement('canvas');
      c.width = Math.round(img.naturalWidth * k); c.height = Math.round(img.naturalHeight * k);
      c.getContext('2d').drawImage(img, 0, 0, c.width, c.height); URL.revokeObjectURL(img.src);
      const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', .85));
      if (!blob || blob.size >= file.size) return;
      const list = new DataTransfer(); list.items.add(new File([blob], 'poster.jpg', { type: 'image/jpeg' })); input.files = list.files;
    } catch { /* server akan menolak berkas yang bukan gambar */ }
  }));

  // Pilihan hari di beranda dan halaman film. Hari dari tautan dipilih lebih dulu.
  const days = $$('button.day');
  days.forEach(d => d.addEventListener('click', () => {
    days.forEach(x => x.setAttribute('aria-pressed', x === d));
    $$('.day-block').forEach(b => b.hidden = b.id !== d.getAttribute('aria-controls'));
  }));
  (days.find(d => d.getAttribute('aria-pressed') === 'true') || days[0])?.click();

  // Peta kursi.
  const form = $('#reserve-form');
  if (form) {
    const seats = $$('input[name="kursi[]"]:not(:disabled)', form), max = 6, price = Number(form.dataset.price);
    const note = $('#seat-note'), names = $('#seat-names'), total = $('#seat-total'), button = $('#seat-submit');
    const update = () => {
      const picked = seats.filter(s => s.checked);
      if (!names) return;
      names.textContent = picked.map(s => s.dataset.code).join(', ') || 'Belum ada';
      total.textContent = rupiah(picked.length * price);
      if (button) button.disabled = !picked.length;
      return picked.length;
    };
    seats.forEach(s => s.addEventListener('change', () => {
      note.textContent = '';
      if (seats.filter(x => x.checked).length > max) { s.checked = false; note.textContent = `Maksimal ${max} kursi dalam satu pesanan. Lepas satu kursi dulu untuk menggantinya.`; }
      update();
    }));
    update();
    addEventListener('pageshow', update);
    // Cari blok kursi kosong bersebelahan yang paling dekat ke tengah, sekitar dua pertiga ke belakang.
    const finder = $('#finder');
    if (finder) {
      finder.hidden = false;
      const rows = $$('.seat-row', form).map(r => [...r.children].filter(c => c.matches('.seat,.aisle')).map(c => c.querySelector('input')));
      const best = (n, crossAisle) => {
        let top = null;
        rows.forEach((row, y) => {
          const cells = crossAisle ? row.filter(Boolean) : row;
          for (let x = 0; x + n <= cells.length; x++) {
            const block = cells.slice(x, x + n);
            if (block.some(c => !c || c.disabled)) continue;
            const score = Math.abs(x + (n - 1) / 2 - (cells.length - 1) / 2) + 1.5 * Math.abs(y - (rows.length - 1) * .65);
            if (!top || score < top.score) top = { score, block };
          }
        });
        return top?.block;
      };
      $$('button', finder).forEach(b => b.addEventListener('click', () => {
        const n = Number(b.dataset.n), block = best(n) || best(n, true);
        $$('button', finder).forEach(x => x.setAttribute('aria-pressed', x === b && !!block));
        if (!block) { note.textContent = `Tidak ada ${n} kursi berdampingan yang kosong. Coba jumlah lain atau pilih sendiri.`; return; }
        note.textContent = '';
        seats.forEach(s => s.checked = block.includes(s));
        update();
        const h = $('.hall-scroll'), box = h.getBoundingClientRect(), mid = block[Math.floor(n / 2)].getBoundingClientRect();
        h.scrollLeft += mid.left + mid.width / 2 - box.left - box.width / 2;
      }));
    }
    const hall = $('.hall-scroll');
    if (hall.scrollWidth > hall.clientWidth + 4) { $('#hall-hint').hidden = false; hall.scrollLeft = (hall.scrollWidth - hall.clientWidth) / 2; }
  }

  // Hitung mundur memakai sisa detik dari server, bukan jam perangkat pengguna.
  const clock = $('#countdown');
  if (clock) {
    const end = performance.now() + Number(clock.dataset.seconds) * 1000;
    const timer = setInterval(tick, 500);
    function tick() {
      const left = Math.max(0, Math.ceil((end - performance.now()) / 1000));
      const h = Math.floor(left / 3600), m = Math.floor(left / 60) % 60;
      clock.textContent = (h ? h + ':' : '') + String(m).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0');
      clock.classList.toggle('late', left <= 120);
      if (!left) { clearInterval(timer); setTimeout(() => location.reload(), 1200); }
    }
    tick();
  }

  // Tab dashboard admin; tab terakhir diingat setelah formulir dikirim.
  // Di HP deretan tab bisa digeser; pastikan tab yang aktif terlihat.
  const current = $('.tabs a[aria-current]');
  if (current) current.parentElement.scrollLeft = current.offsetLeft - 40;
  const tabs = $$('.tabs a').filter(a => a.hash && a.pathname === location.pathname);
  if (tabs.length) {
    const show = name => {
      if (!tabs.some(t => t.hash === '#' + name)) name = tabs[0].hash.slice(1);
      tabs.forEach(t => t.hash === '#' + name ? t.setAttribute('aria-current', 'true') : t.removeAttribute('aria-current'));
      $$('.tab').forEach(s => s.hidden = s.id !== name);
      sessionStorage.setItem('lokik-tab', name);
    };
    tabs.forEach(t => t.addEventListener('click', e => { e.preventDefault(); history.replaceState(null, '', t.hash); show(t.hash.slice(1)); }));
    show(location.hash.slice(1) || sessionStorage.getItem('lokik-tab') || '');
  }
})();
