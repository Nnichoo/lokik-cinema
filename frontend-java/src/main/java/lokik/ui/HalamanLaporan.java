package lokik.ui;

import java.awt.Dimension;
import java.awt.FontMetrics;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.awt.event.MouseEvent;
import java.awt.geom.Path2D;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import javax.swing.JPanel;
import lokik.model.Format;
import lokik.model.Laporan;
import lokik.model.Menu;

/** Laporan penjualan untuk admin. */
class HalamanLaporan extends Halaman {
    private static final long serialVersionUID = 1L;
    private int hari = 7;

    HalamanLaporan(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.LAPORAN; }

    @Override protected void muat() {
        LocalDate kini = LocalDate.now();
        ambil(() -> repo.laporan(kini.minusDays(hari - 1L), kini), this::susun);
    }

    private void susun(Laporan l) {
        isi.add(Tema.wadah(new TataLetak.Jajar(16, true, 1, 0), Tema.kolom(6, Tema.judulBesar("Laporan penjualan"),
                Tema.redup(Format.tanggal(l.getDari()) + " sampai " + Format.tanggal(l.getSampai()))),
                new Tombol("Simpan laporan", Tombol.Gaya.BIASA, () -> app.simpan(l))));
        JPanel chip = Tema.alir(8);
        for (int n : new int[] {7, 14, 30}) {
            chip.add(new Tombol(n + " hari", Tombol.Gaya.PILIHAN, () -> { hari = n; muat(); }).setTerpilih(n == hari));
        }
        isi.add(chip);
        isi.add(Tema.wadah(new TataLetak.Jajar(16, false, 1.2, 1, 1, 1.2), angka("Pendapatan", Format.rupiah(l.getPendapatan())),
                angka("Tiket terjual", String.valueOf(l.getTiket())), angka("Pesanan lunas", String.valueOf(l.getPesanan())),
                angka("Dana dikembalikan", Format.rupiah(l.getPengembalian()))));
        isi.add(Tema.kartu(Tema.PANEL, 24, new TataLetak.Kolom(20), Tema.subjudul("Pendapatan harian"), new GrafikHarian(l.getHarian())));
        JPanel film = Tema.kartu(Tema.PANEL, 24, new TataLetak.Kolom(14), Tema.subjudul("Film terlaris"));
        int maks = l.getFilmTerlaris().values().stream().max(Integer::compare).orElse(1);
        l.getFilmTerlaris().entrySet().stream().limit(8)
                .forEach(e -> film.add(new Batang(e.getKey(), e.getValue() + " tiket", (double) e.getValue() / maks)));
        if (l.getFilmTerlaris().isEmpty()) film.add(Tema.redup("Belum ada tiket terjual pada rentang ini."));
        JPanel studio = Tema.kartu(Tema.PANEL, 24, new TataLetak.Kolom(14), Tema.subjudul("Kursi terisi per studio"));
        l.getKeterisian().forEach((n, p) -> studio.add(new Batang(n, Format.persen(p), p / 100)));
        if (l.getKeterisian().isEmpty()) studio.add(Tema.redup("Belum ada film yang tayang pada rentang ini."));
        isi.add(Tema.wadah(new TataLetak.Kisi(420, 20), film, studio));
    }

    private static JPanel angka(String nama, String nilai) {
        return Tema.kartu(Tema.PANEL, 20, new TataLetak.Kolom(4), Tema.redup(nama), Tema.label(nilai, Tema.judul(34), Tema.TEKS));
    }

    /** Batang mendatar untuk satu film atau studio. */
    private static final class Batang extends JPanel {
        private static final long serialVersionUID = 1L;
        private final String nama, nilai;
        private final double bagian;

        Batang(String nama, String nilai, double bagian) {
            this.nama = nama;
            this.nilai = nilai;
            this.bagian = bagian;
            setOpaque(false);
            getAccessibleContext().setAccessibleName(nama + ", " + nilai);
        }

        @Override public Dimension getPreferredSize() { return new Dimension(300, 38); }

        @Override protected void paintComponent(Graphics g) {
            Graphics2D g2 = Tema.halus(g);
            g2.setFont(Tema.biasa(14));
            FontMetrics m = g2.getFontMetrics();
            int kanan = getWidth() - m.stringWidth(nilai);
            String t = nama;
            while (t.length() > 1 && m.stringWidth(t) > kanan - 16) t = t.substring(0, t.length() - 2) + "…";
            g2.setColor(Tema.TEKS);
            g2.drawString(t, 0, 15);
            g2.drawString(nilai, kanan, 15);
            g2.setColor(Tema.PANEL_TERANG);
            g2.fillRoundRect(0, 25, getWidth(), 9, 4, 4);
            g2.setColor(Tema.AKSEN);
            if (bagian > 0) g2.fillRoundRect(0, 25, Math.max(4, (int) (getWidth() * Math.min(1, bagian))), 9, 4, 4);
            g2.dispose();
        }
    }

    /** Diagram batang pendapatan per hari. Nilai lengkapnya muncul saat kursor berada di atas batang. */
    private static final class GrafikHarian extends JPanel {
        private static final long serialVersionUID = 1L;
        private static final int BAWAH = 28, ATAS = 26;
        private final transient List<Map.Entry<LocalDate, Long>> data;
        private final long maks;

        GrafikHarian(Map<LocalDate, Long> harian) {
            data = new ArrayList<>(harian.entrySet());
            maks = Math.max(1, harian.values().stream().max(Long::compare).orElse(1L));
            setOpaque(false);
            setToolTipText("");
            getAccessibleContext().setAccessibleName("Diagram pendapatan harian");
        }

        @Override public Dimension getPreferredSize() { return new Dimension(600, 260); }

        @Override public String getToolTipText(MouseEvent e) {
            int i = e.getX() * data.size() / Math.max(1, getWidth());
            if (i < 0 || i >= data.size()) return null;
            return Format.tanggal(data.get(i).getKey()) + ": " + Format.rupiah(data.get(i).getValue());
        }

        @Override protected void paintComponent(Graphics g) {
            if (data.isEmpty()) return;
            Graphics2D g2 = Tema.halus(g);
            g2.setFont(Tema.biasa(13));
            FontMetrics m = g2.getFontMetrics();
            int dasar = getHeight() - BAWAH;
            double lebar = (double) getWidth() / data.size();
            int batang = (int) Math.max(4, Math.min(56, lebar - 8)), tiap = (int) Math.ceil(64 / lebar);
            boolean diberiNilai = false;
            for (int i = 0; i < data.size(); i++) {
                long n = data.get(i).getValue();
                int x = (int) (i * lebar + (lebar - batang) / 2), t = (int) ((dasar - ATAS) * n / maks);
                if (n > 0) {
                    Path2D p = new Path2D.Float();
                    int r = Math.min(4, t);
                    p.moveTo(x, dasar);
                    p.lineTo(x, dasar - t + r);
                    p.quadTo(x, dasar - t, x + r, dasar - t);
                    p.lineTo(x + batang - r, dasar - t);
                    p.quadTo(x + batang, dasar - t, x + batang, dasar - t + r);
                    p.lineTo(x + batang, dasar);
                    g2.setColor(Tema.AKSEN);
                    g2.fill(p);
                }
                // Hanya hari tertinggi yang diberi angka di atasnya, supaya diagram tidak penuh tulisan.
                if (n == maks && n > 0 && !diberiNilai) {
                    diberiNilai = true;
                    tengah(g2, m, Format.rupiah(n), x + batang / 2, dasar - t - 8, Tema.TEKS);
                }
                if (i % tiap == 0) {
                    LocalDate h = data.get(i).getKey();
                    tengah(g2, m, h.getDayOfMonth() + "/" + h.getMonthValue(), x + batang / 2, getHeight() - 8, Tema.REDUP);
                }
            }
            g2.setColor(Tema.GARIS);
            g2.drawLine(0, dasar, getWidth(), dasar);
            g2.dispose();
        }

        private void tengah(Graphics2D g2, FontMetrics m, String t, int x, int y, java.awt.Color warna) {
            int w = m.stringWidth(t);
            g2.setColor(warna);
            g2.drawString(t, Math.max(0, Math.min(getWidth() - w, x - w / 2)), y);
        }
    }
}
