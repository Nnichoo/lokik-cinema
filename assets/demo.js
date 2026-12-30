// Lokik.Id versi demo: seluruh logika berjalan di browser, data tersimpan di localStorage.
(() => {
  'use strict';
  const $ = (s, el = document) => el.querySelector(s), $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const esc = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const rupiah = n => 'Rp' + Number(n).toLocaleString('id-ID');
  const lcfirst = s => s === 'Hari ini' || s === 'Besok' ? s.toLowerCase() : s;
  const MENIT = 60e3, JAM = 60 * MENIT, HARI = 24 * JAM, WIB = 7 * JAM;

  // ---- Waktu. Semua jam memakai WIB, di mana pun pengunjung berada. ----
  const hariKe = t => Math.floor((t + WIB) / HARI);
  const mulaiHari = d => d * HARI - WIB;
  const fmt = o => { const f = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', ...o }); return t => f.format(t); };
  const jam = t => new Date(t + WIB).toISOString().slice(11, 16);
  const tanggal = fmt({ weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  const tglPendek = fmt({ weekday: 'long', day: 'numeric', month: 'short' });
  const tglTahun = fmt({ day: 'numeric', month: 'long', year: 'numeric' });
  const labelHari = d => { const s = d - hariKe(Date.now()); return s === 0 ? 'Hari ini' : s === 1 ? 'Besok' : tglPendek(mulaiHari(d) + 12 * JAM); };

  // ---- Data bioskop ----
  const FILMS = window.FILMS, BIOSKOP = 'Lokik Cinema Surabaya';
  const STUDIO = [
    { nama: 'Studio 1', tipe: 'Regular', baris: 6, kolom: 8, kali: 1 }, { nama: 'Studio 2', tipe: 'Regular', baris: 8, kolom: 12, kali: 1 },
    { nama: 'Studio 3', tipe: 'Premiere', baris: 5, kolom: 10, kali: 1.5 }, { nama: 'Studio 4', tipe: 'IMAX', baris: 10, kolom: 16, kali: 2 }];
  const RAK = ['Aksi & fiksi ilmiah', 'Animasi & keluarga', 'Horor & thriller', 'Drama & komedi', 'Genre lain'];
  // Film dengan tahun terbaru di depan; pada tahun yang sama, yang terakhir di daftar lebih dulu.
  const URUT = FILMS.map((f, i) => [f, i]).sort((a, b) => b[0].tahun - a[0].tahun || b[1] - a[1]).map(x => x[0]);

  // Jadwal dihitung dari tanggal, jadi demo ini tidak pernah kehabisan jadwal. Aturannya sama dengan versi Laravel.
  const cache = new Map();
  function jadwalHari(d) {
    if (cache.has(d)) return cache.get(d);
    const out = [], geser = Math.abs(d - hariKe(Date.UTC(2026, 0, 1))) * 9, akhirPekan = [0, 6].includes(new Date(d * HARI).getUTCDay());
    STUDIO.forEach((s, i) => {
      let m = 10 * 60 + 30 + i * 15;
      for (let n = 0; m <= 21 * 60 + 30; n++) {
        const film = FILMS[(n * STUDIO.length + i + geser) % FILMS.length], mulai = mulaiHari(d) + m * MENIT;
        out.push({ id: `${d}-${i}-${n}`, hari: d, film, studio: s, mulai, selesai: mulai + film.durasi * MENIT, harga: (akhirPekan ? 50000 : 40000) * s.kali });
        m = Math.ceil((m + film.durasi + 20) / 5) * 5;
      }
    });
    out.sort((a, b) => a.mulai - b.mulai || (a.id < b.id ? -1 : 1));
    cache.set(d, out); return out;
  }
  const mendatang = (hari = 14) => { const d = hariKe(Date.now()); return Array.from({ length: hari }, (_, i) => jadwalHari(d + i)).flat().filter(s => s.mulai > Date.now()); };
  const cariJadwal = id => { const m = /^(\d{1,6})-([0-3])-(\d{1,2})$/.exec(id || ''); return m ? jadwalHari(Number(m[1])).find(s => s.id === id) : undefined; };
  const kodeKursi = s => Array.from({ length: s.baris }, (_, b) => Array.from({ length: s.kolom }, (_, k) => String.fromCharCode(65 + b) + (k + 1)));
  // Kursi "terisi" buatan: selalu sama untuk jadwal yang sama.
  function acak(teks) { let h = 2166136261; for (const c of teks) h = Math.imul(h ^ c.charCodeAt(0), 16777619); h ^= h >>> 13; h = Math.imul(h, 1540483477); return ((h ^ h >>> 15) >>> 0) / 4294967296; }
  function terisi(j) {
    const set = new Set(), padat = .05 + acak(j.id) * .35;
    // Dihitung per pasang kursi supaya terlihat seperti rombongan, bukan titik acak.
    kodeKursi(j.studio).forEach((row, b) => row.forEach((k, i) => { if (acak(`${j.id}/${b}/${i >> 1}`) < padat) set.add(k); }));
    data.pesanan.filter(p => p.jadwal === j.id && ['PENDING', 'PAID'].includes(status(p))).forEach(p => p.kursi.forEach(k => set.add(k)));
    return set;
  }
  const sisa = j => { const n = j.studio.baris * j.studio.kolom - terisi(j).size; return n === 0 ? 'Penuh' : n <= 10 ? `Sisa ${n} kursi` : `${n} kursi kosong`; };

  // ---- Penyimpanan ----
  const KUNCI = 'lokik-demo-1', KOSONG = () => ({ user: null, pesanan: [], transaksi: [] });
  let data = KOSONG(), pesan = null, jedaTimer = null;
  function muat() {
    try {
      const d = JSON.parse(localStorage.getItem(KUNCI));
      if (d && Array.isArray(d.pesanan) && Array.isArray(d.transaksi)) data = { ...d, pesanan: d.pesanan.filter(p => cariJadwal(p.jadwal)) };
      else if (localStorage.getItem(KUNCI) === null) data = KOSONG();
    } catch { /* penyimpanan diblokir: data hanya bertahan selama tab ini terbuka */ }
  }
  function simpan() { try { localStorage.setItem(KUNCI, JSON.stringify(data)); } catch { /* lihat muat() */ } }
  const status = p => p.status === 'PENDING' && p.batas <= Date.now() ? 'EXPIRED' : p.status;
  const tertahan = () => data.pesanan.find(p => status(p) === 'PENDING');
  const labelStatus = p => ({ PENDING: 'Menunggu pembayaran', PAID: 'Lunas', EXPIRED: 'Kedaluwarsa', CANCELLED: p.dibayar ? 'Dibatalkan' : 'Kursi dilepas' }[status(p)]);
  function catat(jenis, jumlah, pesanan) {
    data.user.saldo += jenis === 'PAYMENT' ? -jumlah : jumlah;
    data.transaksi.unshift({ jenis, jumlah, sesudah: data.user.saldo, waktu: Date.now(), pesanan });
  }
  const kodeBaru = () => { const h = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; return 'LKK-' + [...crypto.getRandomValues(new Uint8Array(12))].map(x => h[x % 32]).join(''); };

  // ---- Alamat halaman: #/film/dune-part-two?hari=20817 ----
  const url = (jalur, q = {}) => { const s = new URLSearchParams(Object.entries(q).filter(([, v]) => v !== '' && v != null)).toString(); return '#/' + jalur + (s ? '?' + s : ''); };
  const baca = () => { const [jalur, q = ''] = location.hash.replace(/^#\/?/, '').split('?'); return { bagian: jalur.split('/').filter(Boolean), q: new URLSearchParams(q) }; };
  const pergi = ke => { if (location.hash === ke) tampil(); else location.hash = ke; };

  // ---- Potongan tampilan ----
  const poster = (f, kelas = '', segera = false) => `<span class="poster ${kelas}" style="--tone:${f.tone}"><span class="poster-name" aria-hidden="true">${esc(f.judul)}</span><img src="assets/posters/${f.poster}" alt=""${segera ? '' : ' loading="lazy"'}></span>`;
  const fakta = f => `<ul class="facts"><li>${esc(f.genre)}</li><li>${f.tahun}</li><li>${f.durasi} menit</li><li>${esc(f.rating)}</li></ul>`;
  const aktif = ya => ya ? ' aria-current="true"' : '';
  const kartu = (f, jadwal, hari) => `<a class="film" href="${url('film/' + f.slug, { hari })}">${poster(f)}<h3 class="h3">${esc(f.judul)}</h3><p class="muted small num">${f.tahun}</p><p class="muted small">${esc(f.genre)}<br>${f.durasi} menit, ${esc(f.rating)}</p>
    ${!jadwal.length ? '<p class="small muted next">Belum ada jadwal</p>' : `<p class="next num">${hari !== '' ? jadwal.map(s => jam(s.mulai)).join(', ') : labelHari(jadwal[0].hari) + ' ' + jam(jadwal[0].mulai)}</p>`}</a>`;
  const kosong = (judul, isi) => `<div class="wrap page"><div class="empty"><h1 class="title">${judul}</h1><p class="lead muted">${isi}</p><a class="btn btn-primary" href="#/">Lihat film yang tayang</a></div></div>`;

  // ---- Halaman ----
  function beranda(q) {
    const cari = (q.get('cari') || '').trim().slice(0, 100), semua = mendatang(), hariAda = [...new Set(semua.map(s => s.hari))].slice(0, 7);
    const genres = [...new Set(FILMS.flatMap(f => f.genre.split('/').map(g => g.trim())))].sort((a, b) => a.localeCompare(b, 'id'));
    const genre = !cari && genres.includes(q.get('genre')) ? q.get('genre') : '', hari = !cari && hariAda.includes(Number(q.get('hari'))) ? Number(q.get('hari')) : '';
    const per = new Map(FILMS.map(f => [f, semua.filter(s => s.film === f && (hari === '' || s.hari === hari))]));
    const films = URUT.filter(f => (!cari || (f.judul + ' ' + f.genre + ' ' + f.tahun).toLowerCase().includes(cari.toLowerCase())) && (!genre || f.genre.split('/').some(g => g.trim() === genre)) && (hari === '' || per.get(f).length));
    const penuh = !cari && !genre && hari === '', judul = cari ? `Hasil untuk “${esc(cari)}”` : hari !== '' ? `${genre || 'Film'} ${lcfirst(labelHari(hari))}` : genre || 'Semua film';
    let h = '';
    if (penuh) {
      const pilihan = films.filter(f => per.get(f).length).slice(0, 5);
      h += `<section class="hero" style="--tone:${pilihan[0].tone}" aria-label="Film pilihan"><h1 class="sr">Film yang sedang tayang di Lokik.Id</h1>${pilihan.map((f, i) => `
        <div class="slide" id="pilihan-${f.slug}" data-tone="${f.tone}"${i ? ' hidden' : ''}><div class="wrap"><div class="hero-copy"><h2 class="display">${esc(f.judul)}</h2>${fakta(f)}<p class="lead">${esc(f.sinopsis)}</p>
        <div class="times">${per.get(f).slice(0, 3).map(s => `<a class="time" href="${url('kursi/' + s.id)}"><strong class="num">${jam(s.mulai)}</strong><span>${labelHari(s.hari)}, ${s.studio.tipe}</span></a>`).join('')}</div>
        <p><a class="link" href="${url('film/' + f.slug)}">Semua jadwal ${esc(f.judul)}</a></p></div>
        <div class="hero-art full"><img class="hero-blur" src="assets/posters/${f.poster}" alt="">${poster(f, '', !i)}</div></div></div>`).join('')}
        <div class="picks"><div class="wrap">${pilihan.map((f, i) => `<button class="pick" type="button" aria-controls="pilihan-${f.slug}" aria-pressed="${!i}" aria-label="Tampilkan ${esc(f.judul)}">${poster(f, 'poster-thumb', true)}</button>`).join('')}</div></div></section>`;
      h += `<section class="board"><div class="wrap"><h2 class="title">Jadwal di layar</h2><div class="days no-print" role="group" aria-label="Pilih hari jadwal">${hariAda.map(d => `<button class="day" type="button" aria-controls="papan-${d}" aria-pressed="false">${labelHari(d)}</button>`).join('')}</div>${hariAda.map(d => `
        <div class="day-block" id="papan-${d}"><h3 class="h3">${labelHari(d)}</h3><ul>${semua.filter(s => s.hari === d).slice(0, 8).map(s => `<li><a class="board-row" href="${url('kursi/' + s.id)}"><strong class="board-time num">${jam(s.mulai)}</strong><span class="board-film"><b>${esc(s.film.judul)}</b><span>${s.studio.nama}, ${s.studio.tipe}</span></span><span class="board-seats num">${sisa(s)}</span><strong class="board-price num">${rupiah(s.harga)}</strong></a></li>`).join('')}</ul>
        <p class="board-more"><a class="link" href="${url('', { hari: d })}">Semua film ${lcfirst(labelHari(d))}</a></p></div>`).join('')}</div></section>`;
    }
    const H = penuh ? 2 : 1, h2 = H + 1;
    h += `<section class="wrap page" id="film"><div class="bar"><h${H} class="title">${judul}</h${H}><form class="search" role="search" id="cari-form"><label class="sr" for="cari">Cari judul, genre, atau tahun</label><input class="field" id="cari" type="search" name="cari" value="${esc(cari)}" placeholder="Cari judul atau genre" maxlength="100"><button class="btn">Cari</button></form></div>
      <nav class="days picker" aria-label="Hari tayang"><a class="day" href="${url('', { genre, ke: genre ? '' : 'film' })}"${aktif(hari === '' && !cari)}>Semua hari</a>${hariAda.map(d => `<a class="day" href="${url('', { hari: d, genre })}"${aktif(hari === d)}>${labelHari(d)}</a>`).join('')}</nav>
      <nav class="days genres" aria-label="Genre"><a class="day" href="${url('', { hari, ke: hari === '' ? 'film' : '' })}"${aktif(!genre && !cari)}>Semua genre</a>${genres.map(g => `<a class="day" href="${url('', { hari, genre: g })}"${aktif(genre === g)}>${g}</a>`).join('')}</nav>`;
    const isi = list => `<div class="films">${list.map(f => kartu(f, per.get(f), hari)).join('')}</div>`;
    if (!films.length) h += '<div class="empty"><p class="h3">Tidak ada film yang cocok.</p><p class="muted">Coba kata yang lebih pendek, atau lihat semua film yang sedang tayang.</p><a class="btn" href="#/?ke=film">Lihat semua film</a></div>';
    else if (cari || genre) h += isi(films);
    else h += RAK.map(r => [r, films.filter(f => f.rak === r)]).filter(x => x[1].length).map(([r, l]) => `<section class="shelf"><h${h2} class="h2">${esc(r)}</h${h2}>${isi(l)}</section>`).join('');
    return { judul: penuh ? 'Sedang tayang' : cari ? 'Cari: ' + cari : genre || 'Film ' + lcfirst(labelHari(hari)), html: h + '</section>', fokus: q.get('ke') === 'film' ? '#film' : null };
  }

  function halamanFilm(slug, q) {
    const f = FILMS.find(x => x.slug === slug); if (!f) return hilang();
    const jadwal = mendatang().filter(s => s.film === f), hari = [...new Set(jadwal.map(s => s.hari))], pilih = Number(q.get('hari'));
    const lain = URUT.filter(x => x !== f).map(x => [acak(f.slug + x.slug), x]).sort((a, b) => a[0] - b[0]).slice(0, 4).map(x => x[1]);
    return { judul: f.judul, html: `<section class="film-top full" style="--tone:${f.tone}"><img class="backdrop" src="assets/posters/${f.poster}" alt=""><div class="wrap">${poster(f, '', true)}<div class="copy"><h1 class="display" style="font-size:clamp(40px,7vw,100px)">${esc(f.judul)}</h1>${fakta(f)}</div><p class="lead full">${esc(f.sinopsis)}</p></div></section>
      <section class="wrap page"><h2 class="title">Pilih jadwal</h2><div class="days no-print" role="group" aria-label="Pilih hari">${hari.map(d => `<button class="day" type="button" aria-controls="hari-${d}" aria-pressed="${d === pilih}">${labelHari(d)}</button>`).join('')}</div>
      ${hari.map(d => `<div class="day-block" id="hari-${d}"><h3 class="h3">${tanggal(mulaiHari(d))}</h3>${STUDIO.map(st => [st, jadwal.filter(s => s.hari === d && s.studio === st)]).filter(x => x[1].length).map(([st, l]) => `<div class="studio-row"><div><p class="h3">${st.nama}</p><p class="muted small">${BIOSKOP}, ${st.tipe}</p></div><div class="times">${l.map(s => `<a class="time" href="${url('kursi/' + s.id)}"><strong class="num">${jam(s.mulai)}</strong><span class="num">${rupiah(s.harga)}</span><span class="num">${sisa(s)}</span></a>`).join('')}</div></div>`).join('')}</div>`).join('')}</section>
      <section class="wrap page" style="padding-top:0"><h2 class="h2" style="margin-bottom:24px">Film lain yang tayang</h2><div class="films">${lain.map(x => `<a class="film" href="${url('film/' + x.slug)}">${poster(x)}<h3 class="h3">${esc(x.judul)}</h3><p class="muted small">${esc(x.genre)}</p></a>`).join('')}</div></section>` };
  }

  function halamanKursi(id) {
    const j = cariJadwal(id); if (!j) return hilang();
    if (j.mulai <= Date.now()) return { judul: 'Jadwal lewat', html: kosong('Film sudah dimulai', 'Jadwal ini tidak bisa dipesan lagi. Pilih jadwal lain yang masih tersedia.') };
    const s = j.studio, isi = terisi(j), tahan = tertahan(), tengah = s.kolom >= 8 ? s.kolom / 2 | 0 : 0, dewasa = parseInt(j.film.rating) >= 17;
    return { judul: 'Pilih kursi ' + j.film.judul, html: `<div class="wrap page" style="padding-bottom:0"><h1 class="title">Pilih kursi</h1>
      <ul class="facts" style="margin-top:12px"><li><a class="link" href="${url('film/' + j.film.slug, { hari: j.hari })}">${esc(j.film.judul)}</a></li><li class="num">${labelHari(j.hari)}, ${jam(j.mulai)} WIB</li><li>${s.nama}, ${s.tipe}</li></ul>
      <div class="split" style="margin-bottom:64px"><form id="reserve-form" class="hall" data-price="${j.harga}" data-id="${j.id}">
      ${tahan ? '' : `<div class="finder" id="finder"><span>Berapa orang? Kami carikan kursi yang berdampingan.</span><div role="group" aria-label="Jumlah orang">${[1, 2, 3, 4, 5, 6].map(n => `<button type="button" data-n="${n}">${n}</button>`).join('')}</div></div>`}
      <p class="hint" id="hall-hint" hidden>Geser ke samping untuk melihat semua kursi.</p>
      <div class="hall-scroll"><div class="hall-inner"><div class="screen" style="--tone:${j.film.tone}"><div class="screen-art full"><img src="assets/posters/${j.film.poster}" alt=""></div><span class="screen-name">Layar</span></div>
      ${kodeKursi(s).map((row, b) => { const n = String.fromCharCode(65 + b); return `<div class="seat-row" role="group" aria-label="Baris ${n}"><span class="row-name" aria-hidden="true">${n}</span>${row.map((k, i) => `<label class="seat"><input type="checkbox" name="kursi" value="${k}" aria-label="Kursi ${k}"${isi.has(k) ? ' disabled' : ''}><span>${i + 1}</span></label>${i + 1 === tengah ? '<span class="aisle"></span>' : ''}`).join('')}<span class="row-name" aria-hidden="true">${n}</span></div>`; }).join('')}</div></div>
      <ul class="legend"><li><span class="swatch"></span>Tersedia</li><li><span class="swatch mine"></span>Pilihanmu</li><li><span class="swatch taken"></span>Terisi</li></ul>
      ${dewasa ? '<label class="check-line adult"><input type="checkbox" name="usia" required> Semua penonton di pesanan ini berusia 17 tahun ke atas.</label>' : ''}</form>
      <aside class="panel side order">${tahan ? `<p>Selesaikan dulu pesananmu yang belum dibayar, atau lepas kursinya.</p><a class="btn btn-primary btn-block" href="${url('tiket/' + tahan.kode)}">Buka pesanan</a>` : `<h2 class="h2 wide">Pesananmu</h2><div class="kv"><span class="muted wide">Kursi</span><strong id="seat-names" aria-live="polite">Belum ada</strong></div><div class="kv wide"><span class="muted">Harga per kursi</span><strong class="num">${rupiah(j.harga)}</strong></div><div class="kv"><span class="muted wide">Total</span><strong class="sum num" id="seat-total">Rp0</strong></div>
      <button form="reserve-form" id="seat-submit" class="btn btn-primary btn-block" disabled>${data.user ? 'Tahan kursi' : 'Masuk untuk memesan'}</button><p class="muted small wide">Kursi ditahan 10 menit selagi kamu membayar. Maksimal 6 kursi.</p>`}<p class="err" id="seat-note" role="alert" style="grid-column:1/-1"></p></aside></div></div>` };
  }

  const halamanMasuk = () => ({ judul: 'Masuk', html: `<div class="auth"><div class="auth-form"><h1 class="title">Coba sebagai penonton</h1><p class="muted">Kamu langsung mendapat saldo virtual Rp500.000. Tulis nama panggilan saja, tidak perlu email atau kata sandi.</p>
    <form class="form" id="masuk-form"><label>Nama<input class="field" name="nama" required maxlength="40" autocomplete="off"></label><button class="btn btn-primary">Mulai</button></form>
    <p class="demo-note">Ini versi demo. Namamu dan pesananmu hanya tersimpan di browser ini dan tidak dikirim ke mana pun.</p></div>
    <div class="auth-art" aria-hidden="true">${['interstellar', 'inside-out-2', 'dune-part-two', 'laskar-pelangi'].map(s => poster(FILMS.find(f => f.slug === s))).join('')}</div></div>` });

  function daftarTiket(q) {
    const lalu = q.get('lihat') === 'lalu', depan = p => ['PENDING', 'PAID'].includes(status(p)) && cariJadwal(p.jadwal).selesai > Date.now();
    const semua = data.pesanan.map(p => [p, cariJadwal(p.jadwal)]), akan = semua.filter(x => depan(x[0])).sort((a, b) => a[1].mulai - b[1].mulai), list = lalu ? semua.filter(x => !depan(x[0])).sort((a, b) => b[0].dibuat - a[0].dibuat) : akan;
    return { judul: 'Tiket saya', html: `<div class="wrap page"><h1 class="title">Tiket saya</h1><nav class="tabs" aria-label="Jenis tiket"><a href="#/tiket"${aktif(!lalu)}>Akan datang (${akan.length})</a><a href="#/tiket?lihat=lalu"${aktif(lalu)}>Riwayat</a></nav>
      ${list.length ? '' : `<div class="empty"><p class="h3">${lalu ? 'Belum ada riwayat tiket.' : 'Tidak ada tiket yang akan datang.'}</p><a class="btn btn-primary" href="#/">Pilih film</a></div>`}
      <ul class="list" style="margin-top:20px">${list.map(([p, j]) => `<li><a class="booking" href="${url('tiket/' + p.kode)}">${poster(j.film, 'poster-thumb')}<div><h2 class="h3">${esc(j.film.judul)}</h2><p class="muted small num">${tanggal(j.mulai)} pukul ${jam(j.mulai)}<br>${j.studio.nama}, kursi ${p.kursi.map(esc).join(', ')}</p></div><div class="end"><strong class="num">${rupiah(p.total)}</strong><p class="status status-${status(p)}">${labelStatus(p)}</p></div></a></li>`).join('')}</ul></div>` };
  }

  function halamanTiket(kode) {
    const p = data.pesanan.find(x => x.kode === kode); if (!p) return hilang();
    const j = cariJadwal(p.jadwal), st = status(p), saldo = data.user.saldo, batas = j.mulai - JAM;
    const judul = { PENDING: 'Bayar pesanan', PAID: 'Tiketmu siap', EXPIRED: 'Waktu bayar habis', CANCELLED: p.dibayar ? 'Pesanan dibatalkan' : 'Kursi dilepas' }[st];
    let sisi;
    if (st === 'PENDING') sisi = `<p>Bayar sebelum waktu habis</p><p class="clock" id="countdown" role="timer"></p><div class="kv"><span class="muted">${p.kursi.length} kursi</span><strong class="num">${rupiah(p.total)}</strong></div><div class="kv"><span class="muted">Saldomu</span><strong class="num">${rupiah(saldo)}</strong></div>
      ${saldo >= p.total ? `<div class="kv"><span class="muted">Sisa setelah bayar</span><strong class="num">${rupiah(saldo - p.total)}</strong></div><button class="btn btn-primary btn-block" data-aksi="bayar">Bayar ${rupiah(p.total)}</button>` : `<p class="err">Saldomu kurang ${rupiah(p.total - saldo)}.</p><a class="btn btn-primary btn-block" href="#/saldo">Isi saldo</a><p class="muted small">Kursi tetap ditahan. Setelah mengisi saldo, buka lagi pesanan ini dari Tiket saya.</p>`}
      <button class="btn btn-block" data-aksi="lepas">Lepas kursi</button><p class="muted small">Simulasi: tidak ada uang sungguhan.</p>`;
    else if (st === 'PAID') sisi = `<div class="kv"><span class="muted">Total dibayar</span><strong class="sum num">${rupiah(p.total)}</strong></div><p class="muted small num">Dibayar ${tglTahun(p.dibayar)} pukul ${jam(p.dibayar)} WIB dengan saldo virtual. Tiket ini contoh dan tidak berlaku di bioskop.</p><button class="btn btn-primary btn-block" type="button" data-aksi="cetak">Cetak tiket</button>
      ${Date.now() <= batas ? `<button class="btn btn-danger btn-block" data-aksi="batal">Batalkan pesanan</button><p class="muted small num">Bisa dibatalkan sampai ${tglTahun(batas)} pukul ${jam(batas)} WIB dengan pengembalian penuh.</p>` : '<p class="muted small">Pesanan tidak bisa dibatalkan lagi karena sudah kurang dari 60 menit sebelum tayang.</p>'}`;
    else sisi = `<p>${p.dibayar ? `Saldo sebesar ${rupiah(p.total)} sudah dikembalikan.` : 'Kursi sudah dilepas dan saldomu tidak terpotong.'}</p><a class="btn btn-primary btn-block" href="${url('film/' + j.film.slug)}">Pilih jadwal lagi</a>`;
    return { judul, html: `<div class="wrap page"><h1 class="title no-print">${judul}</h1><div class="split"><article class="ticket ${st === 'PAID' ? '' : 'void'}">${poster(j.film, 'ticket-art', true)}<div><h2 class="title">${esc(j.film.judul)}</h2><dl class="ticket-facts"><div><dt>Tanggal</dt><dd>${tanggal(j.mulai)}</dd></div><div><dt>Jam</dt><dd class="num">${jam(j.mulai)} WIB</dd></div><div><dt>Bioskop</dt><dd>${BIOSKOP}</dd></div><div><dt>Studio</dt><dd>${j.studio.nama}, ${j.studio.tipe}</dd></div></dl></div>
      <dl class="stub"><div><dt>Kursi</dt><dd class="stub-seats">${p.kursi.map(esc).join(', ')}</dd></div>${st === 'PAID' ? `<div class="qr" role="img" aria-label="Kode QR tiket ${esc(p.kode)}">${qr(p.kode)}</div>` : ''}<div><dt>Kode booking</dt><dd class="code">${esc(p.kode)}</dd></div></dl></article><aside class="panel side no-print" data-kode="${esc(p.kode)}">${sisi}</aside></div></div>`, hitung: st === 'PENDING' ? p.batas : 0 };
  }
  function qr(teks) { const q = window.qrcode(0, 'M'); q.addData(teks); q.make(); return q.createSvgTag({ cellSize: 4, margin: 8, scalable: true }); }

  function halamanSaldo() {
    const nama = { TOPUP: 'Isi saldo', PAYMENT: 'Pembayaran tiket', REFUND: 'Pengembalian dana', BONUS: 'Saldo awal' };
    return { judul: 'Saldo', html: `<div class="wrap page"><h1 class="muted">Saldo virtual</h1><p class="title num" style="font-size:clamp(52px,8vw,96px)">${rupiah(data.user.saldo)}</p><div class="split"><section><h2 class="h2">Riwayat</h2><ul class="list">${data.transaksi.map(t => { const p = data.pesanan.find(x => x.kode === t.pesanan); return `<li class="item"><div><p class="h3">${nama[t.jenis] || ''}</p><p class="muted small num">${p ? esc(cariJadwal(p.jadwal).film.judul) + ', ' : ''}${tglTahun(t.waktu)} pukul ${jam(t.waktu)}</p></div><div style="text-align:right"><strong class="num ${t.jenis === 'PAYMENT' ? '' : 'plus'}">${t.jenis === 'PAYMENT' ? '−' : '+'}${rupiah(t.jumlah)}</strong><p class="muted small num">Saldo ${rupiah(t.sesudah)}</p></div></li>`; }).join('')}</ul></section>
      <aside class="panel side"><form id="saldo-form"><fieldset><legend class="h2">Isi saldo</legend><div class="choices">${[50000, 100000, 200000, 300000, 500000].map(n => `<label class="choice"><input type="radio" name="nominal" value="${n}" required${n === 100000 ? ' checked' : ''}><span class="num">${rupiah(n)}</span></label>`).join('')}</div></fieldset><button class="btn btn-primary btn-block" style="margin-top:16px">Tambah saldo</button></form><p class="muted small">Saldo langsung bertambah karena ini hanya simulasi.</p></aside></div></div>` };
  }

  const halamanAkun = () => ({ judul: 'Akun', html: `<div class="wrap page"><h1 class="title">Akun</h1><div class="account"><section><h2 class="h2">Profil</h2><form class="form" id="akun-form"><label>Nama<input class="field" name="nama" value="${esc(data.user.nama)}" required maxlength="40" autocomplete="off"></label><button class="btn btn-primary">Simpan nama</button></form></section>
    <section><h2 class="h2">Data demo</h2><p class="muted" style="margin-top:18px">Nama, saldo, dan tiket hanya ada di browser ini. Hapus semuanya untuk memulai dari awal.</p><button class="btn btn-danger" style="margin-top:18px" data-aksi="hapus">Hapus data demo</button></section></div></div>` });
  const hilang = () => ({ judul: 'Tidak ditemukan', html: kosong('Halaman tidak ditemukan', 'Alamatnya mungkin salah, atau tiketnya dibuat di browser lain.') });

  // ---- Penampil ----
  const RUTE = {
    '': (b, q) => beranda(q), film: (b, q) => halamanFilm(b[1], q), kursi: b => halamanKursi(b[1]), masuk: () => halamanMasuk(),
    tiket: (b, q) => b[1] ? halamanTiket(b[1]) : daftarTiket(q), saldo: () => halamanSaldo(), akun: () => halamanAkun() };
  let pertama = true, diam = false;
  function tampil() {
    muat(); clearInterval(jedaTimer);
    const { bagian, q } = baca(), nama = bagian[0] || '';
    if (['tiket', 'saldo', 'akun'].includes(nama) && !data.user) { lanjut(location.hash); return location.replace('#/masuk'); }
    if (nama === 'masuk' && data.user) return location.replace('#/');
    const hal = (Object.hasOwn(RUTE, nama) ? RUTE[nama] : hilang)(bagian, q);
    document.title = hal.judul + ' — Lokik.Id';
    const u = data.user, di = (...n) => n.includes(nama) ? ' aria-current="page"' : '', t = tertahan();
    $('#menu').innerHTML = `<a class="wide" href="#/"${di('', 'film', 'kursi')}>Film</a>` + (u ? `<a href="#/tiket"${di('tiket')}>Tiket<span class="wide"> saya</span></a><a class="num" href="#/saldo"${di('saldo')}><span class="sr">Saldo </span>${rupiah(u.saldo)}</a><a href="#/akun"${di('akun')}>Akun</a>` : `<a class="btn btn-primary btn-sm" href="#/masuk">Coba demo</a>`);
    $('#isi').innerHTML = (t && bagian[1] !== t.kode ? `<div class="notice no-print"><div class="wrap"><p>Kursimu ditahan sampai <strong class="num">${jam(t.batas)}</strong>.</p><a class="btn btn-primary btn-sm" href="${url('tiket/' + t.kode)}">Lanjut bayar</a></div></div>` : '')
      + (pesan ? `<div class="wrap no-print"><p class="flash flash-${pesan[0]}" role="${pesan[0] === 'ok' ? 'status' : 'alert'}">${esc(pesan[1])}</p></div>` : '') + hal.html;
    pesan = null; pasang(hal);
    if (!pertama && !diam) { $('#isi').focus({ preventScroll: true }); }
    if (!diam) { if (hal.fokus) $(hal.fokus).scrollIntoView(); else scrollTo(0, 0); }
    pertama = diam = false;
  }
  function lanjut(ke) { try { ke ? sessionStorage.setItem('lokik-lanjut', ke) : sessionStorage.removeItem('lokik-lanjut'); } catch { /* tidak wajib */ } }
  function lanjutan() { try { return sessionStorage.getItem('lokik-lanjut'); } catch { return null; } }

  function pasang(hal) {
    $$('.poster img').forEach(i => i.addEventListener('error', () => i.remove()));
    const picks = $$('.pick');
    picks.forEach(p => p.addEventListener('click', () => { picks.forEach(x => x.setAttribute('aria-pressed', x === p)); $$('.slide').forEach(s => { s.hidden = s.id !== p.getAttribute('aria-controls'); if (!s.hidden) $('.hero').style.setProperty('--tone', s.dataset.tone); }); }));
    $$('.genres [aria-current], .picker [aria-current], .tabs [aria-current]').forEach(a => { a.parentElement.scrollLeft = a.offsetLeft - a.parentElement.offsetLeft - 60; });
    const days = $$('button.day');
    days.forEach(d => d.addEventListener('click', () => { days.forEach(x => x.setAttribute('aria-pressed', x === d)); $$('.day-block').forEach(b => b.hidden = b.id !== d.getAttribute('aria-controls')); }));
    (days.find(d => d.getAttribute('aria-pressed') === 'true') || days[0])?.click();
    const kirim = (id, fn) => $(id)?.addEventListener('submit', e => { e.preventDefault(); fn(new FormData(e.target)); });
    kirim('#cari-form', d => pergi(url('', { cari: d.get('cari').trim(), ke: d.get('cari').trim() ? '' : 'film' })));
    kirim('#masuk-form', d => {
      const nama = d.get('nama').trim(); if (!nama) return;
      data = { user: { nama, saldo: 0 }, pesanan: [], transaksi: [] }; catat('BONUS', 500000); simpan();
      const ke = lanjutan(); lanjut(null); pesan = ['ok', `Halo, ${nama}! Saldo virtual Rp500.000 siap dipakai.`]; location.replace(/^#\/(kursi|tiket|saldo|akun)/.test(ke || '') ? ke : '#/');
    });
    kirim('#saldo-form', d => { muat(); const n = Number(d.get('nominal')); if (!data.user || ![50000, 100000, 200000, 300000, 500000].includes(n)) return; catat('TOPUP', n); simpan(); pesan = ['ok', `Saldo bertambah ${rupiah(n)}.`]; tampil(); });
    kirim('#akun-form', d => { const n = d.get('nama').trim(); muat(); if (!n || !data.user) return; data.user.nama = n; simpan(); pesan = ['ok', 'Nama disimpan.']; tampil(); });
    $$('[data-aksi]').forEach(b => b.addEventListener('click', () => aksi(b.dataset.aksi, b.closest('[data-kode]')?.dataset.kode)));
    if (hal.hitung) {
      const tick = () => { const s = Math.max(0, Math.ceil((hal.hitung - Date.now()) / 1000)), c = $('#countdown'); if (!c) return clearInterval(jedaTimer); c.textContent = String(s / 60 | 0).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); c.classList.toggle('late', s <= 120); if (!s) { clearInterval(jedaTimer); setTimeout(tampil, 1200); } };
      jedaTimer = setInterval(tick, 500); tick();
    }
    if ($('#reserve-form')) petaKursi();
  }

  function aksi(jenis, kode) {
    if (jenis === 'cetak') return print();
    if (jenis === 'hapus') { if (!confirm('Hapus nama, saldo, dan semua tiket demo di browser ini?')) return; data = KOSONG(); try { localStorage.removeItem(KUNCI); } catch { /* sudah kosong */ } return pergi('#/'); }
    if (jenis === 'batal' && !confirm('Batalkan semua kursi di pesanan ini? Saldo kembali 100%.')) return;
    muat(); // tab lain mungkin sudah mengubah pesanan ini
    const p = data.pesanan.find(x => x.kode === kode), st = p && status(p), j = p && cariJadwal(p.jadwal);
    if (!p) return tampil();
    if (jenis === 'bayar') {
      if (st !== 'PENDING') pesan = st === 'PAID' ? null : ['bad', 'Waktu bayar sudah habis. Silakan pilih kursi lagi.'];
      else if (j.mulai <= Date.now()) pesan = ['bad', 'Film sudah dimulai.'];
      else if (data.user.saldo < p.total) pesan = ['bad', 'Saldo tidak mencukupi. Silakan isi saldo.'];
      else { catat('PAYMENT', p.total, p.kode); p.status = 'PAID'; p.dibayar = Date.now(); pesan = ['ok', 'Pembayaran berhasil. Selamat menonton!']; }
    } else if (jenis === 'lepas' && st === 'PENDING') { p.status = 'CANCELLED'; pesan = ['ok', 'Kursi sudah dilepas.']; }
    else if (jenis === 'batal' && st === 'PAID') {
      if (Date.now() > j.mulai - JAM) pesan = ['bad', 'Pembatalan ditutup 60 menit sebelum tayang.'];
      else { catat('REFUND', p.total, p.kode); p.status = 'CANCELLED'; pesan = ['ok', `Pesanan dibatalkan. ${rupiah(p.total)} kembali ke saldomu.`]; }
    }
    simpan(); tampil();
  }

  function petaKursi() {
    const form = $('#reserve-form'), seats = $$('input[name=kursi]:not(:disabled)', form), note = $('#seat-note'), names = $('#seat-names'), tombol = $('#seat-submit'), MAKS = 6;
    const hall = $('.hall-scroll');
    if (hall.scrollWidth > hall.clientWidth + 4) { $('#hall-hint').hidden = false; hall.scrollLeft = (hall.scrollWidth - hall.clientWidth) / 2; }
    if (!names) { seats.forEach(s => s.disabled = true); return; }
    const dipilih = () => seats.filter(s => s.checked).map(s => s.value);
    const update = () => { const k = dipilih(); names.textContent = k.join(', ') || 'Belum ada'; $('#seat-total').textContent = rupiah(k.length * Number(form.dataset.price)); tombol.disabled = !k.length; };
    seats.forEach(s => s.addEventListener('change', () => { note.textContent = ''; if (dipilih().length > MAKS) { s.checked = false; note.textContent = `Maksimal ${MAKS} kursi dalam satu pesanan. Lepas satu kursi dulu untuk menggantinya.`; } update(); }));
    // Pilihan kursi dikembalikan setelah pengunjung mengisi namanya.
    try { const s = JSON.parse(sessionStorage.getItem('lokik-kursi')); sessionStorage.removeItem('lokik-kursi'); if (s?.id === form.dataset.id) seats.forEach(x => x.checked = s.kursi.includes(x.value)); } catch { /* tidak wajib */ }
    update();
    const rows = $$('.seat-row', form).map(r => [...r.children].filter(c => c.matches('.seat,.aisle')).map(c => c.querySelector('input')));
    // Cari blok kursi kosong bersebelahan yang paling dekat ke tengah, sekitar dua pertiga ke belakang.
    const terbaik = (n, lewatLorong) => { let top = null; rows.forEach((row, y) => { const cells = lewatLorong ? row.filter(Boolean) : row; for (let x = 0; x + n <= cells.length; x++) { const block = cells.slice(x, x + n); if (block.some(c => !c || c.disabled)) continue; const score = Math.abs(x + (n - 1) / 2 - (cells.length - 1) / 2) + 1.5 * Math.abs(y - (rows.length - 1) * .65); if (!top || score < top.score) top = { score, block }; } }); return top?.block; };
    $$('#finder button').forEach(b => b.addEventListener('click', () => {
      const n = Number(b.dataset.n), block = terbaik(n) || terbaik(n, true);
      $$('#finder button').forEach(x => x.setAttribute('aria-pressed', x === b && !!block));
      if (!block) { note.textContent = `Tidak ada ${n} kursi berdampingan yang kosong. Coba jumlah lain atau pilih sendiri.`; return; }
      note.textContent = ''; seats.forEach(s => s.checked = block.includes(s)); update();
      const box = hall.getBoundingClientRect(), mid = block[n >> 1].getBoundingClientRect(); hall.scrollLeft += mid.left + mid.width / 2 - box.left - box.width / 2;
    }));
    form.addEventListener('submit', e => {
      e.preventDefault(); const kursi = dipilih(), j = cariJadwal(form.dataset.id); if (!kursi.length) return;
      muat();
      if (!data.user) { lanjut(url('kursi/' + j.id)); try { sessionStorage.setItem('lokik-kursi', JSON.stringify({ id: j.id, kursi })); } catch { /* tidak wajib */ } return pergi('#/masuk'); }
      const isi = terisi(j);
      if (tertahan()) pesan = ['bad', 'Kamu masih punya pesanan yang belum dibayar. Bayar atau lepas kursinya dulu.'];
      else if (j.mulai <= Date.now()) pesan = ['bad', 'Jadwal sudah tidak tersedia.'];
      else if (kursi.length > MAKS || kursi.some(k => isi.has(k))) pesan = ['bad', 'Ada kursi yang telah dipesan. Silakan perbarui pilihan.'];
      if (pesan) return tampil();
      const p = { kode: kodeBaru(), jadwal: j.id, kursi, total: j.harga * kursi.length, status: 'PENDING', dibuat: Date.now(), batas: Date.now() + 10 * MENIT };
      data.pesanan.unshift(p); simpan(); pergi(url('tiket/' + p.kode));
    });
  }

  addEventListener('hashchange', () => { if (location.hash !== '#isi') tampil(); });
  $('#lewati').addEventListener('click', e => { e.preventDefault(); $('#isi').focus(); });
  // Perubahan dari tab lain. Halaman dengan isian tidak digambar ulang supaya pilihan tidak hilang.
  addEventListener('storage', e => { if ((e.key === KUNCI || e.key === null) && !['kursi', 'akun', 'masuk'].includes(baca().bagian[0])) { diam = true; tampil(); } });
  tampil();
})();
