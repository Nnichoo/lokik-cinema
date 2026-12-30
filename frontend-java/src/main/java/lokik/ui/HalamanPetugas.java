package lokik.ui;

import java.awt.Color;
import javax.swing.JPanel;
import javax.swing.JTextField;
import lokik.model.Menu;
import lokik.net.LokikRepository.HasilTiket;

/** Pemeriksaan tiket di pintu studio. */
class HalamanPetugas extends Halaman {
    private static final long serialVersionUID = 1L;
    private final JTextField kode = Tema.isian(new JTextField(), "Kode tiket");
    private final Tombol periksa = new Tombol("Periksa", Tombol.Gaya.UTAMA, this::periksa);
    private final JPanel hasil = Tema.kolom(0);

    HalamanPetugas(Aplikasi app) {
        super(app);
        kode.addActionListener(e -> periksa.doClick());
    }

    @Override protected Menu menu() { return Menu.PERIKSA_TIKET; }

    @Override protected void muat() {
        isi.removeAll();
        isi.add(Tema.kolom(6, Tema.judulBesar("Periksa tiket"),
                Tema.redup("Ketik kode pada tiket, atau gunakan alat pemindai yang mengetik ke kotak ini.")));
        isi.add(Tema.wadah(new TataLetak.Jajar(12, true, 1, 0), Tema.berlabel("Kode tiket, contoh LKK-AB12CD34EF56", kode),
                Tema.berlabel(" ", periksa)));
        isi.add(hasil);
        segarkan();
    }

    private void periksa() {
        String k = kode.getText().trim();
        if (k.isEmpty()) {
            app.beriTahu("Isi kode tiketnya dulu.", false);
            return;
        }
        hasil.removeAll();
        segarkan();
        jalankan(periksa, () -> repo.periksaTiket(k), this::tampilkan);
    }

    private void tampilkan(HasilTiket h) {
        boolean sah = "sah".equals(h.keadaan);
        Color warna = sah ? Tema.BAIK : "terlalu-awal".equals(h.keadaan) ? Tema.PERHATIAN : Tema.BURUK;
        JPanel p = Tema.kolom(16, Tema.kartu(warna, 20, new TataLetak.Kolom(0), Tema.paragraf(arti(h.keadaan), Tema.judul(30), Tema.LATAR)));
        Tombol izinkan = null;
        if (sah) {
            Tombol t = new Tombol("Izinkan masuk", Tombol.Gaya.UTAMA, () -> {});
            t.setName("izinkan");
            t.addActionListener(e -> jalankan(t, () -> repo.izinkanMasuk(h.pesanan.getKode()), pesan -> {
                app.beriTahu(pesan, true);
                hasil.removeAll();
                kode.setText("");
                kode.requestFocusInWindow();
                segarkan();
            }));
            izinkan = t;
        }
        p.add(HalamanPesanan.baris(h.pesanan, h.pesanan.getPemesan() + "  |  Kursi " + String.join(", ", h.pesanan.getKursi()), izinkan));
        hasil.removeAll();
        hasil.add(p);
        segarkan();
    }

    static String arti(String keadaan) {
        switch (keadaan) {
            case "sah":          return "Tiket sah";
            case "terlalu-awal": return "Pintu dibuka satu jam sebelum film mulai";
            case "dipakai":      return "Tiket sudah dipakai";
            case "selesai":      return "Film sudah selesai";
            case "belum-bayar":  return "Pesanan belum dibayar";
            default:             return "Pesanan dibatalkan";
        }
    }
}
