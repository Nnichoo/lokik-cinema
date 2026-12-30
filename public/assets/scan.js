// Pemindai QR di halaman petugas. Kamera langsung butuh HTTPS atau localhost; foto QR bisa di mana saja.
(() => {
  const $ = s => document.querySelector(s), box = $('#scan'), note = $('#scan-note'), video = $('#scan-video'), start = $('#scan-start');
  if (!box || !window.jsQR) return;
  box.hidden = false;
  const canvas = document.createElement('canvas'), ctx = canvas.getContext('2d', { willReadFrequently: true });
  const read = (src, w, h, limit) => {
    const k = Math.min(1, limit / Math.max(w, h));
    canvas.width = Math.round(w * k); canvas.height = Math.round(h * k);
    ctx.drawImage(src, 0, 0, canvas.width, canvas.height);
    const px = ctx.getImageData(0, 0, canvas.width, canvas.height);
    return jsQR(px.data, px.width, px.height)?.data;
  };
  const done = text => {
    const code = /LKK-[A-Z0-9]{12}/i.exec(text)?.[0];
    if (!code) { note.textContent = 'QR ini bukan tiket Lokik.Id.'; return false; }
    $('#scan-code').value = code.toUpperCase(); $('#scan-form').submit(); return true;
  };
  $('#scan-photo input').addEventListener('change', async e => {
    const file = e.target.files[0]; if (!file) return;
    note.textContent = 'Membaca foto…';
    try {
      const img = new Image(); img.src = URL.createObjectURL(file); await img.decode();
      // Foto besar dicoba di beberapa ukuran, karena QR kecil bisa hilang saat dikecilkan.
      const text = [1000, 1800, 600].map(n => () => read(img, img.naturalWidth, img.naturalHeight, n)).reduce((r, f) => r || f(), null);
      URL.revokeObjectURL(img.src);
      if (text) done(text); else note.textContent = 'QR tidak terbaca. Foto lebih dekat dan terang, atau ketik kodenya.';
    } catch { note.textContent = 'Foto tidak bisa dibuka. Coba lagi, atau ketik kodenya.'; }
    e.target.value = '';
  });
  if (!navigator.mediaDevices?.getUserMedia) return;
  start.hidden = false;
  let stream;
  const stop = () => { stream?.getTracks().forEach(t => t.stop()); stream = null; video.hidden = true; start.textContent = 'Pindai dengan kamera'; };
  start.addEventListener('click', async () => {
    if (stream) return stop();
    try { stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } }); }
    catch { note.textContent = 'Kamera tidak bisa dibuka. Izinkan kamera di browser, atau pakai foto QR.'; return; }
    video.srcObject = stream; video.hidden = false; await video.play();
    start.textContent = 'Tutup kamera'; note.textContent = 'Arahkan kamera ke QR tiket.';
    const look = () => {
      if (!stream) return;
      const text = video.videoWidth && read(video, video.videoWidth, video.videoHeight, 800);
      if (text && done(text)) return stop();
      setTimeout(look, 150);
    };
    look();
  });
  addEventListener('pagehide', stop);
})();
