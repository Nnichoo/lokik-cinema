package lokik.ui;

import java.awt.BasicStroke;
import java.awt.Color;
import java.awt.Component;
import java.awt.Cursor;
import java.awt.Dimension;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.awt.geom.QuadCurve2D;
import java.util.ArrayList;
import java.util.List;
import javax.swing.JCheckBox;
import javax.swing.JLabel;
import javax.swing.JPanel;
import javax.swing.JTextArea;
import javax.swing.JToggleButton;
import javax.swing.plaf.basic.BasicToggleButtonUI;
import lokik.model.Format;
import lokik.model.Jadwal;
import lokik.model.Kursi;
import lokik.model.Menu;
import lokik.net.LokikRepository.DenahKursi;

/** Denah kursi satu jadwal dan ringkasan harganya. */
class HalamanKursi extends Halaman {
    private static final long serialVersionUID = 1L;
    private static final int MAKS_KURSI = 6;
    private final int jadwalId;
    private final transient List<Kursi> dipilih = new ArrayList<>();
    private final JTextArea daftar = Tema.paragraf("", Tema.tebal(24), Tema.TINTA);
    private final JLabel hitungan = Tema.label("", Tema.biasa(15), Tema.TINTA_REDUP);
    private final JLabel total = Tema.label("", Tema.judul(40), Tema.TINTA);
    private JCheckBox usia;
    private Tombol pesan;

    HalamanKursi(Aplikasi app, int jadwalId) {
        super(app);
        this.jadwalId = jadwalId;
    }

    @Override protected Menu menu() { return Menu.FILM; }

    @Override protected void muat() {
        dipilih.clear();
        ambil(() -> repo.denah(jadwalId), this::susun);
    }

    private void susun(DenahKursi d) {
        Jadwal j = d.jadwal;
        isi.add(Tema.alir(0, new Tombol("Kembali ke jadwal", Tombol.Gaya.TAUTAN,
                () -> app.buka(new HalamanDetailFilm(app, j.getFilm().getId())))));
        JPanel keterangan = Tema.alir(24, new Contoh(Tema.PANEL_TERANG, "Kosong"), new Contoh(Tema.AKSEN, "Pilihanmu"),
                new Contoh(null, "Tidak tersedia"));
        JPanel kiri = Tema.kolom(24, Tema.kolom(6, Tema.judulBesar("Pilih kursi"),
                Tema.redup("Paling banyak " + MAKS_KURSI + " kursi. Kursi ditahan 10 menit sampai dibayar.")),
                new Denah(j, d.kursi), keterangan);
        isi.add(Tema.wadah(new TataLetak.Jajar(48, false, 1.9, 1), kiri, ringkasan(d)));
        perbarui(j);
    }

    private JPanel ringkasan(DenahKursi d) {
        Jadwal j = d.jadwal;
        usia = j.getFilm().isDewasa()
                ? Tema.centang("Semua penonton berusia " + j.getFilm().getRating(), "usia", Tema.TINTA) : null;
        pesan = new Tombol("Tahan kursi", Tombol.Gaya.UTAMA, () -> tahan(j));
        pesan.setName("tahan");
        if (usia != null) usia.addActionListener(e -> perbarui(j));
        JPanel p = Tema.kartu(Tema.KERTAS, 28, new TataLetak.Kolom(16),
                Tema.paragraf(j.getFilm().getJudul(), Tema.judul(32), Tema.TINTA),
                Tema.kolom(3, Tema.label(Format.hariTanggal(j.getMulai()) + ", " + Format.jam(j.getMulai()), Tema.biasa(15), Tema.TINTA),
                        Tema.label(j.getStudio().toString(), Tema.biasa(15), Tema.TINTA)),
                daftar, Tema.kolom(0, hitungan, total));
        if (usia != null) p.add(usia);
        p.add(pesan);
        JPanel luar = Tema.kolom(16, p);
        if (d.tertunda != null) {
            luar.add(Tema.kartu(Tema.PANEL, 20, new TataLetak.Kolom(12),
                    Tema.paragraf("Kamu punya pesanan yang belum dibayar. Bayar atau lepas dulu sebelum memesan lagi.", Tema.biasa(15), Tema.TEKS),
                    Tema.alir(0, new Tombol("Buka pesanan", Tombol.Gaya.BIASA, () -> app.buka(new HalamanTiket(app, d.tertunda))))));
        }
        return luar;
    }

    private void perbarui(Jadwal j) {
        List<String> kode = new ArrayList<>();
        for (Kursi k : dipilih) kode.add(k.getKode());
        long harga = j.getHargaTiket();
        daftar.setText(kode.isEmpty() ? "Belum ada kursi" : String.join(", ", kode));
        hitungan.setText(dipilih.size() + " kursi x " + Format.rupiah(harga));
        total.setText(Format.rupiah(harga * dipilih.size()));
        pesan.setEnabled(!dipilih.isEmpty() && (usia == null || usia.isSelected()));
        segarkan();
    }

    private void tahan(Jadwal j) {
        List<Integer> ids = new ArrayList<>();
        for (Kursi k : dipilih) ids.add(k.getId());
        boolean cukupUmur = usia != null && usia.isSelected();
        // Jika gagal, denah diambil ulang karena kursinya mungkin baru saja dipesan orang lain.
        jalankan(pesan, () -> repo.tahanKursi(jadwalId, ids, cukupUmur), p -> app.buka(new HalamanTiket(app, p.getId())), this::muat);
    }

    /** Layar dan kursi. Ukuran kursi menyesuaikan lebar yang tersedia. */
    private final class Denah extends JPanel {
        private static final long serialVersionUID = 1L;
        private static final int LAYAR = 64, HURUF = 28;
        private final transient Jadwal jadwal;
        private final int kolom, baris;

        Denah(Jadwal j, List<Kursi> kursi) {
            super(null);
            this.jadwal = j;
            this.kolom = Math.max(1, j.getStudio().getKolom());
            this.baris = Math.max(1, j.getStudio().getBaris());
            setOpaque(false);
            for (Kursi k : kursi) add(new TombolKursi(k, this::ubah));
        }

        private boolean ubah(Kursi k, boolean pilih) {
            if (pilih && dipilih.size() >= MAKS_KURSI) {
                app.beriTahu("Paling banyak " + MAKS_KURSI + " kursi dalam satu pesanan.", false);
                return false;
            }
            if (pilih) dipilih.add(k);
            else dipilih.remove(k);
            perbarui(jadwal);
            return true;
        }

        private int sel() { return Math.max(24, Math.min(54, (getWidth() - 2 * HURUF) / kolom)); }
        private int kiri() { return (getWidth() - sel() * kolom) / 2; }

        @Override public Dimension getPreferredSize() { return new Dimension(560, LAYAR + 24 + sel() * baris); }

        @Override public void doLayout() {
            int s = sel(), celah = Math.max(4, s / 7);
            for (Component c : getComponents()) {
                Kursi k = ((TombolKursi) c).kursi;
                c.setBounds(kiri() + (k.getNomor() - 1) * s + celah / 2, LAYAR + 24 + (k.getBaris().charAt(0) - 'A') * s + celah / 2,
                        s - celah, s - celah);
            }
        }

        @Override protected void paintComponent(Graphics g) {
            Graphics2D g2 = Tema.halus(g);
            int w = getWidth(), s = sel();
            g2.setColor(Tema.TEKS);
            g2.setStroke(new BasicStroke(5f, BasicStroke.CAP_ROUND, BasicStroke.JOIN_ROUND));
            g2.draw(new QuadCurve2D.Float(w * .12f, 30, w / 2f, -6, w * .88f, 30));
            g2.setFont(Tema.biasa(13));
            g2.setColor(Tema.REDUP);
            g2.drawString("Layar", (w - g2.getFontMetrics().stringWidth("Layar")) / 2, 46);
            for (int i = 0; i < baris; i++) {
                String h = String.valueOf((char) ('A' + i));
                g2.drawString(h, kiri() - 20, LAYAR + 24 + i * s + s / 2 + 5);
            }
            g2.dispose();
        }
    }

    private interface SaatBerubah { boolean ubah(Kursi k, boolean pilih); }

    private static final class TombolKursi extends JToggleButton {
        private static final long serialVersionUID = 1L;
        private final transient Kursi kursi;

        TombolKursi(Kursi k, SaatBerubah aksi) {
            super(String.valueOf(k.getNomor()));
            this.kursi = k;
            setUI(new BasicToggleButtonUI());
            setName("kursi-" + k.getKode());
            setEnabled(k.isTersedia());
            setOpaque(false);
            setBorder(null);
            setFont(Tema.tebal(13));
            setRolloverEnabled(true);
            if (k.isTersedia()) setCursor(Cursor.getPredefinedCursor(Cursor.HAND_CURSOR));
            getAccessibleContext().setAccessibleName("Kursi " + k.getKode() + (k.isTersedia() ? "" : ", tidak tersedia"));
            addActionListener(e -> { if (!aksi.ubah(k, isSelected())) setSelected(false); });
        }

        @Override public void paint(Graphics g) {
            Graphics2D g2 = Tema.halus(g);
            int w = getWidth(), h = getHeight();
            if (!isEnabled()) {
                g2.setColor(Tema.GARIS);
                g2.drawRoundRect(1, 1, w - 3, h - 3, 10, 10);
                g2.drawLine(w / 3, h / 3, w * 2 / 3, h * 2 / 3);
                g2.drawLine(w * 2 / 3, h / 3, w / 3, h * 2 / 3);
            } else {
                boolean sorot = getModel().isRollover();
                g2.setColor(isSelected() ? Tema.AKSEN : sorot ? Tema.GARIS : Tema.PANEL_TERANG);
                g2.fillRoundRect(0, 0, w, h, 10, 10);
                g2.setFont(getFont());
                g2.setColor(isSelected() ? Tema.DI_AKSEN : Tema.TEKS);
                java.awt.FontMetrics m = g2.getFontMetrics();
                g2.drawString(getText(), (w - m.stringWidth(getText())) / 2, (h + m.getAscent() - m.getDescent()) / 2);
            }
            if (isFocusOwner()) {
                g2.setColor(Tema.PERHATIAN);
                g2.setStroke(new BasicStroke(2f));
                g2.drawRoundRect(1, 1, w - 3, h - 3, 9, 9);
            }
            g2.dispose();
        }
    }

    /** Satu contoh warna kursi beserta artinya. */
    private static final class Contoh extends JLabel {
        private static final long serialVersionUID = 1L;
        Contoh(Color warna, String arti) {
            super(arti);
            setFont(Tema.biasa(14));
            setForeground(Tema.REDUP);
            setIconTextGap(9);
            setIcon(new javax.swing.Icon() {
                @Override public int getIconWidth() { return 18; }
                @Override public int getIconHeight() { return 18; }
                @Override public void paintIcon(Component c, Graphics g, int x, int y) {
                    Graphics2D g2 = Tema.halus(g);
                    g2.setColor(warna == null ? Tema.GARIS : warna);
                    if (warna != null) g2.fillRoundRect(x, y, 18, 18, 6, 6);
                    else {
                        g2.drawRoundRect(x, y, 17, 17, 6, 6);
                        g2.drawLine(x + 6, y + 6, x + 11, y + 11);
                        g2.drawLine(x + 11, y + 6, x + 6, y + 11);
                    }
                    g2.dispose();
                }
            });
        }
    }
}
