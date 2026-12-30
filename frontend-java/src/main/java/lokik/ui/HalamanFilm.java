package lokik.ui;

import java.awt.Color;
import java.awt.Component;
import java.awt.Cursor;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.awt.LinearGradientPaint;
import java.awt.event.MouseAdapter;
import java.awt.event.MouseEvent;
import java.time.LocalDate;
import java.util.Comparator;
import java.util.List;
import java.util.Map;
import javax.swing.AbstractAction;
import javax.swing.BorderFactory;
import javax.swing.JComboBox;
import javax.swing.JComponent;
import javax.swing.JPanel;
import javax.swing.JTextField;
import javax.swing.KeyStroke;
import lokik.model.Film;
import lokik.model.Format;
import lokik.model.Jadwal;
import lokik.model.Menu;
import lokik.net.LokikRepository.Katalog;

/** Katalog film dengan pencarian, genre, dan pilihan hari. */
class HalamanFilm extends Halaman {
    private static final long serialVersionUID = 1L;
    private static final String SEMUA = "Semua genre";
    private String cari = "", genre = "";
    private transient LocalDate hari;

    HalamanFilm(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.FILM; }

    @Override protected void muat() { ambil(() -> repo.katalog(cari, genre, hari), this::susun); }

    private void susun(Katalog k) {
        boolean disaring = !cari.isEmpty() || !genre.isEmpty() || hari != null;
        if (!disaring) k.film.stream().filter(f -> !f.getJadwal().isEmpty()).findFirst().ifPresent(f -> isi.add(sorotan(f)));
        isi.add(saringan(k));
        if (k.film.isEmpty()) {
            isi.add(Tema.kolom(14, Tema.subjudul("Tidak ada film yang cocok."),
                    Tema.alir(0, new Tombol("Tampilkan semua film", Tombol.Gaya.BIASA, () -> {
                        cari = genre = "";
                        hari = null;
                        muat();
                    }))));
            return;
        }
        JPanel kisi = Tema.wadah(new TataLetak.Kisi(190, 24));
        for (Film f : k.film) kisi.add(kartu(f));
        isi.add(kisi);
    }

    private JPanel saringan(Katalog k) {
        JTextField kotak = Tema.isian(new JTextField(cari), "Cari judul, genre, atau tahun");
        kotak.addActionListener(e -> { cari = kotak.getText().trim(); muat(); });
        Tombol tekan = new Tombol("Cari", Tombol.Gaya.BIASA, () -> { cari = kotak.getText().trim(); muat(); });
        JComboBox<String> pilih = Tema.pilihan(new JComboBox<>(), "Genre");
        pilih.addItem(SEMUA);
        k.genre.forEach(pilih::addItem);
        pilih.setSelectedItem(genre.isEmpty() ? SEMUA : genre);
        pilih.addActionListener(e -> {
            String baru = SEMUA.equals(pilih.getSelectedItem()) ? "" : (String) pilih.getSelectedItem();
            if (!baru.equals(genre)) { genre = baru; muat(); }
        });
        JPanel chip = Tema.alir(8);
        chip.add(new Tombol("Semua hari", Tombol.Gaya.PILIHAN, () -> { hari = null; muat(); }).setTerpilih(hari == null));
        for (Map.Entry<LocalDate, String> h : k.hari.entrySet()) {
            chip.add(new Tombol(h.getValue(), Tombol.Gaya.PILIHAN, () -> { hari = h.getKey(); muat(); })
                    .setTerpilih(h.getKey().equals(hari)));
        }
        return Tema.kolom(18, Tema.wadah(new TataLetak.Jajar(12, true, 1, 0, 0),
                Tema.berlabel("Cari judul, genre, atau tahun", kotak), Tema.berlabel("Genre", pilih),
                Tema.berlabel(" ", tekan)), chip);
    }

    /** Film utama di bagian atas, dengan latar sewarna posternya. */
    private JComponent sorotan(Film f) {
        Tombol pesan = new Tombol("Pilih jadwal", Tombol.Gaya.UTAMA, () -> app.buka(new HalamanDetailFilm(app, f.getId())));
        JPanel kiri = Tema.kolom(16, Tema.paragraf(f.getJudul().toUpperCase(), Tema.judul(66), Tema.TEKS),
                Tema.paragraf(rincian(f), Tema.tebal(15), Tema.TEKS),
                Tema.paragraf(ringkas(f.getSinopsis(), 190), Tema.biasa(16), Tema.TEKS), Tema.alir(0, pesan));
        Color warna = Poster.warna(f);
        JPanel p = new JPanel(new TataLetak.Jajar(40, true, 1, 0)) {
            private static final long serialVersionUID = 1L;
            @Override protected void paintComponent(Graphics g) {
                Graphics2D g2 = Tema.halus(g);
                g2.setPaint(new LinearGradientPaint(0, 0, Math.max(1, getWidth()), 0, new float[] {0, 1},
                        new Color[] {warna, warna.brighter()}));
                g2.fillRoundRect(0, 0, getWidth(), getHeight(), 24, 24);
                g2.dispose();
            }
        };
        p.setOpaque(false);
        p.setBorder(BorderFactory.createEmptyBorder(28, 40, 28, 32));
        p.add(kiri);
        p.add(new Poster(f, 220));
        return p;
    }

    private JComponent kartu(Film f) {
        List<Jadwal> j = f.getJadwal();
        String info = j.isEmpty() ? "Belum ada jadwal" : Format.hari(j.get(0).getTanggal()) + " " + Format.jam(j.get(0).getMulai())
                + ", mulai " + Format.rupiah(j.stream().map(Jadwal::getHargaTiket).min(Comparator.naturalOrder()).orElse(0L));
        JPanel teks = Tema.kolom(3, Tema.label(f.getJudul(), Tema.tebal(16), Tema.TEKS),
                Tema.label(f.getGenre(), Tema.biasa(13), Tema.REDUP), Tema.label(info, Tema.biasa(13), Tema.TEKS));
        JPanel p = Tema.kolom(10, new Poster(f, 0), teks);
        keDetail(p, f);
        return p;
    }

    private void keDetail(JPanel p, Film f) {
        Runnable buka = () -> app.buka(new HalamanDetailFilm(app, f.getId()));
        p.setName("film-" + f.getId());
        p.setFocusable(true);
        p.setCursor(Cursor.getPredefinedCursor(Cursor.HAND_CURSOR));
        p.getAccessibleContext().setAccessibleName(f.getJudul());
        p.addMouseListener(new MouseAdapter() {
            @Override public void mouseClicked(MouseEvent e) { buka.run(); }
        });
        p.getInputMap().put(KeyStroke.getKeyStroke("ENTER"), "buka");
        p.getActionMap().put("buka", new AbstractAction() {
            private static final long serialVersionUID = 1L;
            @Override public void actionPerformed(java.awt.event.ActionEvent e) { buka.run(); }
        });
        Component judul = ((JPanel) p.getComponent(1)).getComponent(0);
        p.addFocusListener(new java.awt.event.FocusAdapter() {
            @Override public void focusGained(java.awt.event.FocusEvent e) {
                judul.setForeground(Tema.PERHATIAN);
                p.scrollRectToVisible(new java.awt.Rectangle(0, 0, p.getWidth(), p.getHeight()));
            }
            @Override public void focusLost(java.awt.event.FocusEvent e) { judul.setForeground(Tema.TEKS); }
        });
    }

    static String rincian(Film f) {
        return (f.getTahun() == null ? "" : f.getTahun() + "  |  ") + f.getGenre() + "  |  " + f.durasiTeks() + "  |  " + f.getRating();
    }

    static String ringkas(String t, int maks) {
        return t.length() <= maks ? t : t.substring(0, Math.max(1, t.lastIndexOf(' ', maks))).replaceAll("[,.;: ]+$", "") + "…";
    }
}
