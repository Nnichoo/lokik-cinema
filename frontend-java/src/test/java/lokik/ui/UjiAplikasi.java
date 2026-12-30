package lokik.ui;

import java.awt.Component;
import java.awt.Container;
import java.awt.Graphics2D;
import java.awt.RenderingHints;
import java.awt.image.BufferedImage;
import java.io.File;
import java.util.Random;
import java.util.concurrent.Callable;
import java.util.concurrent.FutureTask;
import java.util.function.Predicate;
import javax.imageio.ImageIO;
import javax.swing.AbstractButton;
import javax.swing.JComboBox;
import javax.swing.JLabel;
import javax.swing.SwingUtilities;
import javax.swing.text.JTextComponent;
import lokik.model.Pelanggan;
import lokik.net.ApiClient;
import lokik.net.LokikRepository;

/**
 * Tes ujung ke ujung: menekan tombol di halaman sungguhan yang terhubung ke backend. Jendela tidak ditampilkan.
 * Tes ini membuat akun dan pesanan, jadi hanya boleh dijalankan pada database percobaan.
 */
public final class UjiAplikasi {
    private static final String SANDI = System.getProperty("lokik.sandi", "");
    private static Aplikasi app;
    private static int lulus;
    /** Kesalahan yang terjadi di jalur tampilan. Tanpa ini, tes bisa lulus padahal ada tombol yang rusak. */
    private static volatile Throwable salah;

    public static void main(String[] args) throws Exception {
        String alamat = System.getProperty("lokik.api");
        if (alamat == null || !"ya".equals(System.getProperty("lokik.databasePercobaan"))) {
            System.err.println("DIBATALKAN: jalankan dengan -Dlokik.api=... -Dlokik.databasePercobaan=ya. Lihat README.");
            System.exit(1);
        }
        System.setProperty("java.awt.headless", "true");
        Thread.setDefaultUncaughtExceptionHandler((t, e) -> salah = e);
        try {
            uji(alamat);
        } catch (Throwable t) {
            if (app != null) gambar("GAGAL");
            t.printStackTrace();
            System.exit(1);
        }
        System.out.println("OK: " + lulus + " pemeriksaan aplikasi lulus.");
        System.exit(0);
    }

    private static void uji(String alamat) throws Exception {
        di(() -> {
            app = new Aplikasi(new LokikRepository(new ApiClient(alamat)));
            app.setSize(Integer.getInteger("lokik.lebar", 1240), Integer.getInteger("lokik.tinggi", 820));
            app.addNotify();
            return null;
        });
        tunggu();
        gambar("01-masuk");

        // ---------- pelanggan ----------
        isi("Email", "tidak-ada@contoh.test");
        isi("Kata sandi", "salah-sekali");
        tekan("kirim");
        ada("Email atau password salah.", app.getKabar());
        tekan("ganti");
        String email = "uji" + System.nanoTime() + "@contoh.test";
        isi("Nama", "Rani Uji");
        isi("Email", email);
        isi("Kata sandi", "rahasia-uji");
        isi("Ulangi kata sandi", "beda-sekali");
        tekan("kirim");
        benar(app.getPengguna() == null, "konfirmasi sandi salah harus ditolak");
        gambar("02-daftar");
        isi("Kata sandi", "rahasia-uji");
        isi("Ulangi kata sandi", "rahasia-uji");
        tekan("kirim");
        benar(app.getPengguna() instanceof Pelanggan, "akun baru menjadi Pelanggan");
        sama(500000L, saldo(), "bonus saldo");
        halaman(HalamanFilm.class);
        tekan("Tutup");
        gambar("03-film");
        benar(semua(c -> nama(c).startsWith("film-")).length >= 20, "katalog tampil");

        isi("Cari judul, genre, atau tahun", "zzzz tidak ada");
        tekan("Cari");
        benar(cari(c -> c instanceof JLabel && "Tidak ada film yang cocok.".equals(((JLabel) c).getText())) != null, "pencarian kosong");
        tekan("Tampilkan semua film");
        tekan("Besok");
        gambar("04-film-besok");

        buka(film("Avengers: Doomsday"));
        halaman(HalamanDetailFilm.class);
        tekan(cari(c -> c instanceof Tombol && ((Tombol) c).getText().startsWith("Besok")));
        gambar("05-detail");
        tekan(cari(c -> nama(c).startsWith("jadwal-") && c.isEnabled()));
        halaman(HalamanKursi.class);
        benar(!cari("tahan").isEnabled(), "tanpa kursi belum bisa memesan");
        Component[] kosong = semua(c -> nama(c).startsWith("kursi-") && c.isEnabled());
        for (int i = 0; i < 7; i++) tekan(kosong[10 + i]);
        ada("Paling banyak 6 kursi", app.getKabar());
        for (int i = 2; i < 6; i++) tekan(kosong[10 + i]);
        tekan("Tutup");
        gambar("06-kursi");
        tekan("tahan");
        halaman(HalamanTiket.class);
        benar(((JLabel) cari("hitung-mundur")).getText().matches("(09:5\\d|10:00)"), "hitung mundur 10 menit");
        gambar("07-bayar");
        tekan("bayar");
        ada("Pembayaran berhasil", app.getKabar());
        long sesudah = saldo();
        benar(sesudah < 500000, "saldo terpotong");
        benar(cari(c -> c instanceof HalamanTiket.KodeQr) != null, "kode QR tampil");
        tekan("Tutup");
        gambar("08-tiket");
        tekan("Tiket saya");
        gambar("09-tiket-saya");
        tekan(cari(c -> nama(c).startsWith("pesanan-")));
        tekan("batalkan");
        sama(sesudah, saldo(), "satu tekanan belum membatalkan");
        tekan("batalkan");
        ada("Pembatalan berhasil", app.getKabar());
        sama(500000L, saldo(), "saldo kembali penuh");

        tekan("Saldo");
        tekan("Rp300.000");
        tekan("isi-saldo");
        sama(800000L, saldo(), "top-up");
        benar(cari(c -> c instanceof JLabel && String.valueOf(((JLabel) c).getText()).matches("-Rp.*")) != null, "pembayaran tampil sebagai pengurangan");
        tekan("Tutup");
        gambar("10-saldo");

        // Satu pesanan lagi untuk hari ini, supaya bisa diperiksa petugas.
        tekan("Film");
        tekan("Hari ini");
        buka(cari(c -> nama(c).startsWith("film-")));
        tekan(cari(c -> nama(c).startsWith("jadwal-") && c.isEnabled()));
        tekan(semua(c -> nama(c).startsWith("kursi-") && c.isEnabled())[4]);
        if (cari(c -> "usia".equals(nama(c))) != null) {
            benar(!cari("tahan").isEnabled(), "film dewasa meminta pernyataan umur");
            tekan("usia");
        }
        tekan("tahan");
        tekan("bayar");
        String kode = ((JLabel) cari(c -> c instanceof JLabel && String.valueOf(((JLabel) c).getText()).startsWith("LKK-"))).getText();
        tekan("Keluar");
        benar(app.getPengguna() == null, "keluar");

        // ---------- petugas ----------
        masuk(System.getProperty("lokik.petugas"));
        halaman(HalamanPetugas.class);
        isi("Kode tiket", "LKK-TIDAKADAAAAA");
        tekan("Periksa");
        ada("Tiket tidak ditemukan", app.getKabar());
        isi("Kode tiket", kode);
        tekan("Periksa");
        benar(cari(c -> c instanceof JTextComponent && ((JTextComponent) c).getText().matches("Tiket sah|Pintu dibuka satu jam.*")) != null, "keadaan tiket");
        tekan("Tutup");
        gambar("11-petugas");
        if (cari(c -> "izinkan".equals(nama(c))) != null) {
            tekan("izinkan");
            isi("Kode tiket", kode);
            tekan("Periksa");
            benar(cari(c -> c instanceof JTextComponent && ((JTextComponent) c).getText().equals("Tiket sudah dipakai")) != null, "tiket hanya sekali pakai");
        }
        tekan("Keluar");

        // ---------- admin ----------
        masuk(System.getProperty("lokik.admin"));
        halaman(HalamanLaporan.class);
        tekan("Tutup");
        gambar("12-laporan");
        tekan("Kelola film");
        gambar("13-kelola-film");
        tekan("Tambah film");
        gambar("14-form-film");
        tekan("simpan");
        benar(!app.getKabar().isEmpty() && cari(c -> "simpan".equals(nama(c))) != null, "formulir kosong ditolak dan tetap terbuka");
        String judul = "Film Uji " + System.nanoTime() % 100000;
        isi("Judul", judul);
        isi("Tahun", "2026");
        isi("Genre", "Drama");
        isi("Durasi", "95");
        isi("Rating", "13+");
        isi("Sinopsis", "Film untuk pengujian.");
        tekan("simpan");
        ada("Film berhasil ditambahkan.", app.getKabar());
        tekan(cari(c -> nama(c).startsWith("ubah-")));
        isi("Judul", judul + " B");
        tekan("simpan");
        ada("Film diperbarui.", app.getKabar());
        // Hari dan jam acak, supaya tes bisa diulang tanpa bentrok dengan jadwal dari tes sebelumnya.
        Random acak = new Random();
        int hari = 8 + acak.nextInt(21);
        String jam = "0" + (1 + acak.nextInt(6));
        tekan("Kelola jadwal");
        tekan("Tutup");
        gambar("15-kelola-jadwal");
        di(() -> {
            ((JComboBox<?>) cari("Film", JComboBox.class)).setSelectedIndex(0);
            ((JComboBox<?>) cari("Tanggal", JComboBox.class)).setSelectedIndex(hari);
            return null;
        });
        isi("Jam", "abc");
        tekan("tambah-jadwal");
        ada("Tulis jam seperti", app.getKabar());
        isi("Jam", jam + ".00");
        tekan("tambah-jadwal");
        ada("Jadwal berhasil dibuat.", app.getKabar());
        di(() -> { ((JComboBox<?>) cari("Tanggal", JComboBox.class)).setSelectedIndex(hari); return null; });
        isi("Jam", jam + ".30");
        tekan("tambah-jadwal");
        ada("bertabrakan", app.getKabar());
        tekan("Semua pesanan");
        isi("Kode, nama, atau email", kode);
        tekan("Cari");
        benar(cari(c -> c instanceof JLabel && String.valueOf(((JLabel) c).getText()).contains(kode)) != null, "admin menemukan pesanan");
        tekan("Tutup");
        gambar("16-semua-pesanan");

        // ---------- server mati ----------
        di(() -> { app = new Aplikasi(new LokikRepository(new ApiClient("http://127.0.0.1:9/api"))); app.setSize(Integer.getInteger("lokik.lebar", 1240), Integer.getInteger("lokik.tinggi", 820)); app.addNotify(); return null; });
        tunggu();
        tekan("Lihat film dulu");
        benar(cari(c -> c instanceof JTextComponent && ((JTextComponent) c).getText().startsWith("Server tidak terjangkau")) != null, "pesan server mati");
        benar(cari(c -> c instanceof Tombol && "Coba lagi".equals(((Tombol) c).getText())) != null, "tombol coba lagi");
    }

    // ---------- alat ----------
    private static <T> T di(Callable<T> kerja) throws Exception {
        FutureTask<T> t = new FutureTask<>(kerja);
        SwingUtilities.invokeAndWait(t);
        return t.get();
    }

    private static void tunggu() throws Exception {
        long batas = System.currentTimeMillis() + 20000;
        do {
            Thread.sleep(25);
            if (System.currentTimeMillis() > batas) throw new AssertionError("Server terlalu lama menjawab");
        } while (di(app::isSibuk));
        if (salah != null) throw new AssertionError("Kesalahan di jalur tampilan", salah);
        di(() -> { app.validate(); app.validate(); return null; });
    }

    private static Component cari(Container dalam, Predicate<Component> syarat) {
        for (Component c : dalam.getComponents()) {
            if (!c.isVisible()) continue;
            if (syarat.test(c)) return c;
            Component d = c instanceof Container ? cari((Container) c, syarat) : null;
            if (d != null) return d;
        }
        return null;
    }

    private static Component cari(Predicate<Component> syarat) { return cari(app, syarat); }

    private static Component cari(String nama) {
        Component c = cari(x -> nama.equals(nama(x)));
        if (c == null) throw new AssertionError("Komponen tidak ada: " + nama);
        return c;
    }

    private static Component cari(String nama, Class<?> jenis) { return cari(x -> nama.equals(nama(x)) && jenis.isInstance(x)); }

    private static Component[] semua(Predicate<Component> syarat) {
        java.util.List<Component> hasil = new java.util.ArrayList<>();
        cari(c -> { if (syarat.test(c)) hasil.add(c); return false; });
        return hasil.toArray(new Component[0]);
    }

    private static String nama(Component c) { return c.getName() == null ? "" : c.getName(); }

    private static Component film(String judul) {
        return cari(c -> nama(c).startsWith("film-") && judul.equals(c.getAccessibleContext().getAccessibleName()));
    }

    private static void buka(Component kartu) throws Exception {
        di(() -> {
            ((javax.swing.JComponent) kartu).getActionMap().get("buka").actionPerformed(null);
            return null;
        });
        tunggu();
    }

    private static void tekan(String nama) throws Exception { tekan(cari(c -> c instanceof AbstractButton && nama.equals(nama(c))), nama); }
    private static void tekan(Component c) throws Exception { tekan(c, "yang dicari"); }

    private static void tekan(Component c, String nama) throws Exception {
        if (c == null) throw new AssertionError("Tombol tidak ada: " + nama);
        if (!c.isEnabled()) throw new AssertionError("Tombol mati: " + nama);
        di(() -> { ((AbstractButton) c).doClick(0); return null; });
        tunggu();
    }

    private static void isi(String nama, String nilai) throws Exception {
        Component c = cari(x -> x instanceof JTextComponent && nama.equals(nama(x)));
        if (c == null) throw new AssertionError("Isian tidak ada: " + nama);
        di(() -> { ((JTextComponent) c).setText(nilai); return null; });
    }

    private static void masuk(String email) throws Exception {
        isi("Email", email);
        isi("Kata sandi", SANDI);
        tekan("kirim");
        benar(app.getPengguna() != null, "masuk sebagai " + email);
    }

    private static long saldo() { return ((Pelanggan) app.getPengguna()).getSaldo(); }

    private static void benar(boolean ya, String apa) {
        if (!ya) throw new AssertionError(apa + " (kabar: " + app.getKabar() + ")");
        lulus++;
    }

    private static void sama(long harapan, long hasil, String apa) { benar(harapan == hasil, apa + ": seharusnya " + harapan + ", ternyata " + hasil); }
    private static void ada(String bagian, String teks) { benar(teks.contains(bagian), "seharusnya memuat \"" + bagian + "\", ternyata \"" + teks + "\""); }
    private static void halaman(Class<?> jenis) { benar(jenis.isInstance(app.getHalaman()), "halaman " + jenis.getSimpleName() + " terbuka, ternyata " + app.getHalaman().getClass().getSimpleName()); }

    /** Menyimpan gambar halaman dua kali ukuran asli jika -Dlokik.gambar berisi nama folder. */
    private static void gambar(String nama) throws Exception {
        String folder = System.getProperty("lokik.gambar");
        if (folder == null) return;
        for (int i = 0; i < 60; i++) {
            if (di(() -> semua(c -> c instanceof Poster && !((Poster) c).isSiap()).length == 0)) break;
            Thread.sleep(50);
        }
        BufferedImage b = new BufferedImage(app.getWidth() * 2, app.getHeight() * 2, BufferedImage.TYPE_INT_RGB);
        di(() -> {
            Graphics2D g = b.createGraphics();
            g.scale(2, 2);
            g.setRenderingHint(RenderingHints.KEY_TEXT_ANTIALIASING, RenderingHints.VALUE_TEXT_ANTIALIAS_ON);
            g.setRenderingHint(RenderingHints.KEY_FRACTIONALMETRICS, RenderingHints.VALUE_FRACTIONALMETRICS_ON);
            app.paint(g);
            g.dispose();
            return null;
        });
        ImageIO.write(b, "png", new File(folder, nama + ".png"));
    }
}
