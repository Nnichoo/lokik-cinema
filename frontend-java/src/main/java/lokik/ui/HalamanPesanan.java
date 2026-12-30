package lokik.ui;

import java.util.List;
import javax.swing.JPanel;
import lokik.model.Format;
import lokik.model.Menu;
import lokik.model.Pemesanan;
import lokik.model.StatusPemesanan;

/** Daftar pesanan milik pelanggan: yang akan datang dan riwayat. */
class HalamanPesanan extends Halaman {
    private static final long serialVersionUID = 1L;
    private boolean riwayat;

    HalamanPesanan(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.PESANAN; }

    @Override protected void muat() { ambil(() -> repo.pesananSaya(riwayat), this::susun); }

    private void susun(List<Pemesanan> daftar) {
        isi.add(Tema.judulBesar("Tiket saya"));
        isi.add(Tema.alir(8,
                new Tombol("Akan datang", Tombol.Gaya.PILIHAN, () -> { riwayat = false; muat(); }).setTerpilih(!riwayat),
                new Tombol("Riwayat", Tombol.Gaya.PILIHAN, () -> { riwayat = true; muat(); }).setTerpilih(riwayat)));
        if (daftar.isEmpty()) {
            isi.add(Tema.kolom(14, Tema.teks(riwayat ? "Belum ada riwayat pesanan." : "Belum ada tiket untuk film yang akan tayang."),
                    Tema.alir(0, new Tombol("Lihat film", Tombol.Gaya.UTAMA, () -> app.buka(Menu.FILM)))));
            return;
        }
        JPanel susunan = Tema.kolom(12);
        for (Pemesanan p : daftar) {
            Tombol buka = new Tombol(p.getStatus() == StatusPemesanan.PENDING ? "Bayar" : "Buka",
                    p.getStatus() == StatusPemesanan.PENDING ? Tombol.Gaya.UTAMA : Tombol.Gaya.BIASA,
                    () -> app.buka(new HalamanTiket(app, p.getId())));
            buka.setName("pesanan-" + p.getId());
            susunan.add(baris(p, "Kursi " + String.join(", ", p.getKursi()), buka));
        }
        isi.add(susunan);
    }

    /** Satu baris pesanan. Dipakai juga oleh halaman admin. */
    static JPanel baris(Pemesanan p, String tambahan, java.awt.Component aksi) {
        JPanel tengah = Tema.kolom(4, Tema.subjudul(p.getFilm().getJudul()),
                Tema.redup(Format.hariTanggal(p.getJadwal().getMulai()) + ", " + Format.jam(p.getJadwal().getMulai())
                        + "  |  " + p.getJadwal().getStudio()), Tema.redup(tambahan));
        JPanel harga = Tema.kolom(4, Tema.label(Format.rupiah(p.getTotal()), Tema.tebal(16), Tema.TEKS),
                Tema.label(p.getKeterangan(), Tema.biasa(14), warna(p.getStatus())));
        JPanel b = Tema.kartu(Tema.PANEL, 16, new TataLetak.Jajar(20, true, 0, 3, 1), new Poster(p.getFilm(), 56), tengah, harga);
        if (aksi != null) b.add(aksi);
        return b;
    }

    static java.awt.Color warna(StatusPemesanan s) {
        switch (s) {
            case PAID:    return Tema.BAIK;
            case PENDING: return Tema.PERHATIAN;
            default:      return Tema.REDUP;
        }
    }
}
