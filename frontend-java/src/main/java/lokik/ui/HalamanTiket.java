package lokik.ui;

import java.awt.BasicStroke;
import java.awt.Color;
import java.awt.Dimension;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.time.LocalDateTime;
import java.util.List;
import java.util.UUID;
import javax.swing.BorderFactory;
import javax.swing.JComponent;
import javax.swing.JLabel;
import javax.swing.JPanel;
import javax.swing.Timer;
import lokik.model.Format;
import lokik.model.Jadwal;
import lokik.model.Menu;
import lokik.model.Pelanggan;
import lokik.model.Pemesanan;
import lokik.model.StatusPemesanan;
import lokik.model.Tiket;

/** Satu pesanan: pembayaran selama masih ditahan, lalu e-ticket sesudah lunas. */
class HalamanTiket extends Halaman {
    private static final long serialVersionUID = 1L;
    private final int id;
    /** Dibuat sekali per halaman, jadi menekan Bayar lagi setelah koneksi putus tidak memotong saldo dua kali. */
    private final String kunciBayar = UUID.randomUUID().toString();
    private Timer mundur;

    HalamanTiket(Aplikasi app, int id) {
        super(app);
        this.id = id;
    }

    @Override protected Menu menu() { return Menu.PESANAN; }

    @Override protected void muat() {
        hentikan();
        ambil(() -> repo.pesanan(id), this::susun);
        ambilDiam(repo::rekening, r -> app.setSaldo(r.saldo));
    }

    @Override void tutup() {
        super.tutup();
        hentikan();
    }

    private void hentikan() { if (mundur != null) mundur.stop(); }

    private void susun(Pemesanan p) {
        isi.add(Tema.alir(0, new Tombol("Kembali ke tiket saya", Tombol.Gaya.TAUTAN, () -> app.buka(Menu.PESANAN))));
        isi.add(Tema.judulBesar(judul(p)));
        isi.add(new Lembar(p));
        if (p.getStatus() == StatusPemesanan.PENDING) isi.add(pembayaran(p));
        else if (p.getStatus() == StatusPemesanan.PAID) isi.add(tindakan(p));
        else isi.add(Tema.alir(12, new Tombol("Pesan lagi", Tombol.Gaya.UTAMA,
                () -> app.buka(new HalamanDetailFilm(app, p.getFilm().getId())))));
    }

    private static String judul(Pemesanan p) {
        switch (p.getStatus()) {
            case PENDING: return "Selesaikan pembayaran";
            case PAID:    return p.getTerpakai() == null ? "Tiketmu siap" : "Tiket sudah dipakai";
            case EXPIRED: return "Waktu bayar habis";
            default:      return p.getKeterangan();
        }
    }

    private JPanel pembayaran(Pemesanan p) {
        long habis = System.nanoTime() + p.getSisaDetik() * 1_000_000_000L;
        JLabel jam = Tema.label(Format.hitungMundur(p.getSisaDetik()), Tema.judul(44), Tema.PERHATIAN);
        jam.setName("hitung-mundur");
        mundur = new Timer(500, e -> {
            long sisa = (habis - System.nanoTime() + 999_999_999L) / 1_000_000_000L;
            jam.setText(Format.hitungMundur(Math.max(0, sisa)));
            if (sisa <= 0) muat();
        });
        mundur.start();
        long saldo = app.getPengguna() instanceof Pelanggan ? ((Pelanggan) app.getPengguna()).getSaldo() : 0;
        Tombol bayar = new Tombol("Bayar " + Format.rupiah(p.getTotal()), Tombol.Gaya.UTAMA, () -> {});
        bayar.setName("bayar");
        bayar.addActionListener(e -> jalankan(bayar, () -> repo.bayar(id, kunciBayar), this::selesai));
        Tombol lepas = new Tombol("Lepas kursi", Tombol.Gaya.BIASA, () -> {});
        lepas.addActionListener(e -> jalankan(lepas, () -> repo.lepas(id), pesan -> {
            app.beriTahu(pesan, true);
            app.buka(new HalamanKursi(app, p.getJadwal().getId()));
        }));
        JPanel tombol = Tema.alir(12, bayar, lepas);
        JPanel kanan = Tema.kolom(14, Tema.teks("Saldo kamu " + Format.rupiah(saldo) + "."), tombol);
        if (saldo < p.getTotal()) {
            tombol.add(new Tombol("Isi saldo", Tombol.Gaya.BIASA, () -> app.buka(Menu.SALDO)));
            kanan.add(Tema.label("Saldo kurang " + Format.rupiah(p.getTotal() - saldo) + ". Kursi tetap ditahan selama kamu mengisi saldo.",
                    Tema.biasa(14), Tema.BURUK), 1);
        }
        return Tema.kartu(Tema.PANEL, 24, new TataLetak.Jajar(40, true, 0, 1),
                Tema.kolom(0, Tema.redup("Sisa waktu bayar"), jam), kanan);
    }

    private JPanel tindakan(Pemesanan p) {
        JPanel t = Tema.alir(12, new Tombol("Simpan tiket", Tombol.Gaya.UTAMA, () -> app.simpan(new Tiket(p))));
        if (p.bisaDibatalkan(LocalDateTime.now())) {
            Tombol[] batal = new Tombol[1];
            batal[0] = Tombol.denganKonfirmasi("Batalkan tiket", "Ya, batalkan dan kembalikan saldo",
                    () -> jalankan(batal[0], () -> repo.batalkan(id), this::selesai));
            batal[0].setName("batalkan");
            t.add(batal[0]);
        }
        return Tema.kolom(14, t, Tema.redup(p.getTerpakai() != null
                ? "Tiket dipakai masuk pukul " + Format.jam(p.getTerpakai()) + "."
                : "Tunjukkan kode QR di pintu studio mulai 60 menit sebelum film. Pembatalan ditutup pada waktu yang sama."));
    }

    private void selesai(String pesan) {
        app.beriTahu(pesan, true);
        muat();
    }

    /** Tiket seperti kertas sobekan: rincian di kiri, kode QR di kanan. */
    private static final class Lembar extends JPanel {
        private static final long serialVersionUID = 1L;
        private static final int SOBEKAN = 260;
        private final boolean berlaku;

        Lembar(Pemesanan p) {
            super(new TataLetak.Jajar(28, true, 0, 1, 0));
            Jadwal j = p.getJadwal();
            berlaku = p.getStatus() == StatusPemesanan.PAID || p.getStatus() == StatusPemesanan.PENDING;
            setOpaque(false);
            setBorder(BorderFactory.createEmptyBorder(24, 24, 24, 20));
            JPanel rincian = Tema.wadah(new TataLetak.Kisi(172, 16), isian("Tanggal", Format.tanggal(j.getTanggal())),
                    isian("Jam", Format.jam(j.getMulai())), isian("Studio", j.getStudio().toString()),
                    isian("Kursi", String.join(", ", p.getKursi())), isian("Total", Format.rupiah(p.getTotal())),
                    isian("Kode pesanan", p.getKode()));
            add(new Poster(p.getFilm(), 150));
            add(Tema.kolom(18, Tema.paragraf(p.getFilm().getJudul(), Tema.judul(38), Tema.TINTA),
                    Tema.label(j.getStudio().getBioskop(), Tema.biasa(15), Tema.TINTA_REDUP), rincian));
            JComponent kanan = p.getQr().isEmpty()
                    ? Tema.paragraf(p.getStatus() == StatusPemesanan.PENDING ? "Kode QR muncul setelah pembayaran." : p.getKeterangan(),
                            Tema.biasa(15), Tema.TINTA_REDUP)
                    : new KodeQr(p.getQr());
            kanan.setPreferredSize(new Dimension(SOBEKAN - 40, p.getQr().isEmpty() ? 60 : 220));
            JPanel sobekan = Tema.kolom(0, kanan);
            sobekan.setBorder(BorderFactory.createEmptyBorder(0, 24, 0, 0));
            add(sobekan);
        }

        private static JPanel isian(String nama, String nilai) {
            return Tema.kolom(2, Tema.label(nama, Tema.biasa(13), Tema.TINTA_REDUP), Tema.label(nilai, Tema.tebal(16), Tema.TINTA));
        }

        @Override protected void paintComponent(Graphics g) {
            Graphics2D g2 = Tema.halus(g);
            int w = getWidth(), h = getHeight(), x = w - SOBEKAN - 8;
            g2.setColor(berlaku ? Tema.KERTAS : new Color(0xd3c4bd));
            g2.fillRoundRect(0, 0, w, h, 20, 20);
            g2.setColor(Tema.LATAR);
            g2.fillOval(x - 11, -11, 22, 22);
            g2.fillOval(x - 11, h - 11, 22, 22);
            g2.setColor(Tema.TINTA_REDUP);
            g2.setStroke(new BasicStroke(1.5f, BasicStroke.CAP_BUTT, BasicStroke.JOIN_BEVEL, 0, new float[] {6, 6}, 0));
            g2.drawLine(x, 18, x, h - 18);
            g2.dispose();
        }
    }

    /** Menggambar kode QR dari baris berisi 0 dan 1. */
    static final class KodeQr extends JPanel {
        private static final long serialVersionUID = 1L;
        private final transient List<String> baris;

        KodeQr(List<String> baris) {
            this.baris = baris;
            setOpaque(false);
            getAccessibleContext().setAccessibleName("Kode QR tiket");
        }

        @Override protected void paintComponent(Graphics g) {
            int n = baris.size(), s = Math.min(getWidth(), getHeight()) / (n + 8), sisi = s * (n + 8);
            int x = (getWidth() - sisi) / 2, y = (getHeight() - sisi) / 2;
            g.setColor(Color.WHITE);
            g.fillRect(x, y, sisi, sisi);
            g.setColor(Color.BLACK);
            for (int b = 0; b < n; b++) {
                for (int k = 0; k < n; k++) {
                    if (baris.get(b).charAt(k) == '1') g.fillRect(x + (k + 4) * s, y + (b + 4) * s, s, s);
                }
            }
        }
    }
}
