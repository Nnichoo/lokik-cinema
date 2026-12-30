package lokik.ui;

import java.awt.Dimension;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.TreeMap;
import javax.swing.JPanel;
import lokik.model.Film;
import lokik.model.Format;
import lokik.model.Jadwal;
import lokik.model.Menu;
import lokik.model.Pelanggan;

/** Sinopsis satu film dan pilihan jadwalnya. */
class HalamanDetailFilm extends Halaman {
    private static final long serialVersionUID = 1L;
    private final int filmId;
    private transient LocalDate hari;

    HalamanDetailFilm(Aplikasi app, int filmId) {
        super(app);
        this.filmId = filmId;
    }

    @Override protected Menu menu() { return Menu.FILM; }

    @Override protected void muat() { ambil(() -> repo.film(filmId), this::susun); }

    private void susun(Film f) {
        isi.removeAll();
        isi.add(Tema.alir(0, new Tombol("Kembali ke daftar film", Tombol.Gaya.TAUTAN, () -> app.buka(Menu.FILM))));
        JPanel kanan = Tema.kolom(18, Tema.paragraf(f.getJudul().toUpperCase(), Tema.judul(54), Tema.TEKS),
                Tema.paragraf(HalamanFilm.rincian(f), Tema.tebal(15), Tema.TEKS),
                Tema.paragraf(f.getSinopsis(), Tema.biasa(16), Tema.REDUP));
        kanan.add(jadwal(f));
        isi.add(Tema.wadah(new TataLetak.Jajar(48, false, 0, 1), new Poster(f, 280), kanan));
        segarkan();
    }

    private JPanel jadwal(Film f) {
        JPanel p = Tema.kolom(20);
        p.setBorder(javax.swing.BorderFactory.createEmptyBorder(12, 0, 0, 0));
        if (f.getJadwal().isEmpty()) {
            p.add(Tema.teks("Belum ada jadwal untuk film ini."));
            return p;
        }
        Map<LocalDate, List<Jadwal>> perHari = new TreeMap<>();
        for (Jadwal j : f.getJadwal()) perHari.computeIfAbsent(j.getTanggal(), t -> new ArrayList<>()).add(j);
        if (hari == null || !perHari.containsKey(hari)) hari = perHari.keySet().iterator().next();
        JPanel chip = Tema.alir(8);
        for (LocalDate t : perHari.keySet()) {
            chip.add(new Tombol(Format.hari(t), Tombol.Gaya.PILIHAN, () -> { hari = t; susun(f); }).setTerpilih(t.equals(hari)));
        }
        p.add(Tema.subjudul("Pilih hari dan jam"));
        p.add(chip);
        Map<String, JPanel> perStudio = new LinkedHashMap<>();
        boolean bolehPesan = app.getPengguna() == null || app.getPengguna() instanceof Pelanggan;
        for (Jadwal j : perHari.get(hari)) {
            String studio = j.getStudio() + ", " + j.getStudio().getBioskop();
            perStudio.computeIfAbsent(studio, s -> Tema.alir(10)).add(jam(j, bolehPesan));
        }
        perStudio.forEach((nama, jam) -> p.add(Tema.kolom(10, Tema.redup(nama), jam)));
        if (!bolehPesan) p.add(Tema.redup("Hanya akun pelanggan yang bisa memesan kursi."));
        return p;
    }

    private Tombol jam(Jadwal j, boolean bolehPesan) {
        boolean penuh = j.getSisaKursi() == 0;
        Tombol t = new Tombol(Format.jam(j.getMulai()) + "   " + (penuh ? "Penuh" : Format.rupiah(j.getHargaTiket())),
                Tombol.Gaya.BIASA, () -> app.perluMasuk(() -> new HalamanKursi(app, j.getId())));
        t.setName("jadwal-" + j.getId());
        t.setEnabled(bolehPesan && !penuh);
        t.setToolTipText(penuh ? null : j.getSisaKursi() + " kursi kosong");
        Dimension d = t.getPreferredSize();
        t.setPreferredSize(new Dimension(Math.max(d.width, 150), d.height));
        return t;
    }
}
