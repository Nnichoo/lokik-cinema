package lokik.ui;

import javax.swing.JPanel;
import javax.swing.JTextField;
import lokik.model.Menu;
import lokik.model.Pemesanan;
import lokik.net.LokikRepository.Lembar;

/** Admin mencari pesanan semua pelanggan. */
class HalamanSemuaPesanan extends Halaman {
    private static final long serialVersionUID = 1L;
    private static final String[][] STATUS = {{"", "Semua"}, {"PAID", "Lunas"}, {"PENDING", "Menunggu bayar"},
            {"CANCELLED", "Dibatalkan"}, {"EXPIRED", "Kedaluwarsa"}};
    private String cari = "", status = "";
    private int halaman = 1;

    HalamanSemuaPesanan(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.SEMUA_PESANAN; }

    @Override protected void muat() { ambil(() -> repo.semuaPesanan(cari, status, halaman), this::susun); }

    private void mulai(String cari, String status) {
        this.cari = cari;
        this.status = status;
        halaman = 1;
        muat();
    }

    private void susun(Lembar<Pemesanan> h) {
        isi.add(Tema.kolom(6, Tema.judulBesar("Semua pesanan"), Tema.redup(h.jumlahData + " pesanan ditemukan")));
        JTextField kotak = Tema.isian(new JTextField(cari), "Kode, nama, atau email");
        Tombol tekan = new Tombol("Cari", Tombol.Gaya.BIASA, () -> mulai(kotak.getText().trim(), status));
        kotak.addActionListener(e -> tekan.doClick());
        JPanel chip = Tema.alir(8);
        for (String[] s : STATUS) {
            chip.add(new Tombol(s[1], Tombol.Gaya.PILIHAN, () -> mulai(cari, s[0])).setTerpilih(s[0].equals(status)));
        }
        isi.add(Tema.kolom(18, Tema.wadah(new TataLetak.Jajar(12, true, 1, 0), Tema.berlabel("Kode, nama, atau email", kotak),
                Tema.berlabel(" ", tekan)), chip));
        JPanel daftar = Tema.kolom(10);
        for (Pemesanan p : h.isi) {
            daftar.add(HalamanPesanan.baris(p, p.getKode() + "  |  " + p.getPemesan() + "  |  Kursi " + String.join(", ", p.getKursi()), null));
        }
        isi.add(h.isi.isEmpty() ? Tema.teks("Tidak ada pesanan yang cocok.") : daftar);
        isi.add(HalamanKelolaJadwal.pindah(halaman, h.jumlahHalaman, n -> { halaman = n; keAtas(); muat(); }));
    }
}
