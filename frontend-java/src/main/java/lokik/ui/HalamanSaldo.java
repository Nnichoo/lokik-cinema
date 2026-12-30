package lokik.ui;

import java.util.UUID;
import javax.swing.JPanel;
import lokik.model.Format;
import lokik.model.Menu;
import lokik.model.TransaksiSaldo;
import lokik.net.LokikRepository.Rekening;

/** Saldo virtual, top-up, dan riwayat transaksi. */
class HalamanSaldo extends Halaman {
    private static final long serialVersionUID = 1L;
    private static final long[] NOMINAL = {50000, 100000, 200000, 300000, 500000};
    private long nominal = 100000;
    /** Diganti hanya setelah top-up berhasil, sehingga percobaan ulang tidak terhitung dua kali. */
    private String kunci = UUID.randomUUID().toString();

    HalamanSaldo(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.SALDO; }

    @Override protected void muat() {
        ambil(repo::rekening, r -> {
            app.setSaldo(r.saldo);
            susun(r);
        });
    }

    private void susun(Rekening r) {
        isi.removeAll();
        JPanel pilihan = Tema.alir(8);
        for (long n : NOMINAL) {
            pilihan.add(new Tombol(Format.rupiah(n), Tombol.Gaya.PILIHAN, () -> { nominal = n; susun(r); }).setTerpilih(n == nominal));
        }
        Tombol isiSaldo = new Tombol("Isi " + Format.rupiah(nominal), Tombol.Gaya.UTAMA, () -> {});
        isiSaldo.setName("isi-saldo");
        isiSaldo.addActionListener(e -> jalankan(isiSaldo, () -> repo.topUp(nominal, kunci), pesan -> {
            kunci = UUID.randomUUID().toString();
            app.beriTahu(pesan, true);
            muat();
        }));
        JPanel kiri = Tema.kolom(20, Tema.kolom(4, Tema.redup("Saldo kamu"), Tema.label(Format.rupiah(r.saldo), Tema.judul(56), Tema.TEKS)),
                Tema.kartu(Tema.PANEL, 24, new TataLetak.Kolom(18), Tema.subjudul("Isi saldo"),
                        Tema.paragraf("Saldo ini virtual, jadi tidak memakai uang sungguhan.", Tema.biasa(15), Tema.REDUP), pilihan, Tema.alir(0, isiSaldo)));
        JPanel kanan = Tema.kolom(0);
        kanan.add(Tema.subjudul("Riwayat"));
        if (r.riwayat.isEmpty()) kanan.add(Tema.redup("Belum ada transaksi."));
        for (TransaksiSaldo t : r.riwayat) kanan.add(baris(t));
        isi.add(Tema.wadah(new TataLetak.Jajar(56, false, 1, 1.1), kiri, kanan));
        segarkan();
    }

    private static JPanel baris(TransaksiSaldo t) {
        JPanel b = Tema.wadah(new TataLetak.Jajar(16, true, 1, 0),
                Tema.kolom(3, Tema.teks(t.getKeterangan() + (t.getFilm().isEmpty() ? "" : ", " + t.getFilm())),
                        Tema.label(Format.tanggal(t.getWaktu().toLocalDate()) + ", " + Format.jam(t.getWaktu()), Tema.biasa(13), Tema.REDUP)),
                Tema.label((t.getJumlah() > 0 ? "+" : "") + Format.rupiah(t.getJumlah()), Tema.tebal(16),
                        t.getJumlah() > 0 ? Tema.BAIK : Tema.TEKS));
        b.setBorder(javax.swing.BorderFactory.createCompoundBorder(
                javax.swing.BorderFactory.createMatteBorder(0, 0, 1, 0, Tema.PANEL_TERANG),
                javax.swing.BorderFactory.createEmptyBorder(14, 0, 14, 0)));
        return b;
    }
}
