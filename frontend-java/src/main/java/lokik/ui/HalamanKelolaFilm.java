package lokik.ui;

import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import javax.swing.JPanel;
import javax.swing.JScrollPane;
import javax.swing.JTextArea;
import javax.swing.JTextField;
import lokik.model.Film;
import lokik.model.Menu;

/** Admin menambah, mengubah, dan menonaktifkan film. */
class HalamanKelolaFilm extends Halaman {
    private static final long serialVersionUID = 1L;

    HalamanKelolaFilm(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.KELOLA_FILM; }

    @Override protected void muat() { ambil(() -> repo.panelAdmin(1).film, this::susun); }

    private void susun(List<Film> film) {
        isi.add(Tema.wadah(new TataLetak.Jajar(16, true, 1, 0), Tema.judulBesar("Kelola film"),
                new Tombol("Tambah film", Tombol.Gaya.UTAMA, () -> form(null))));
        JPanel daftar = Tema.kolom(10);
        for (Film f : film) {
            Tombol ubah = new Tombol("Ubah", Tombol.Gaya.BIASA, () -> form(f));
            ubah.setName("ubah-" + f.getId());
            Tombol status = new Tombol(f.isAktif() ? "Nonaktifkan" : "Aktifkan", Tombol.Gaya.BIASA, () -> {});
            status.setName("status-" + f.getId());
            status.addActionListener(e -> jalankan(status, () -> repo.ubahStatusFilm(f.getId()), this::selesai));
            daftar.add(Tema.kartu(Tema.PANEL, 14, new TataLetak.Jajar(18, true, 0, 1, 0, 0, 0), new Poster(f, 48),
                    Tema.kolom(3, Tema.subjudul(f.getJudul()), Tema.redup(HalamanFilm.rincian(f))),
                    Tema.label(f.isAktif() ? "Aktif" : "Nonaktif", Tema.tebal(14), f.isAktif() ? Tema.BAIK : Tema.REDUP), ubah, status));
        }
        isi.add(daftar);
    }

    private void selesai(String pesan) {
        app.beriTahu(pesan, true);
        muat();
    }

    /** Formulir film baru jika f null, selain itu formulir ubah. */
    private void form(Film f) {
        JTextField judul = isian("Judul", f == null ? "" : f.getJudul());
        JTextField tahun = isian("Tahun", f == null || f.getTahun() == null ? "" : f.getTahun().toString());
        JTextField genre = isian("Genre", f == null ? "" : f.getGenre());
        JTextField durasi = isian("Durasi", f == null ? "" : String.valueOf(f.getDurasi()));
        JTextField rating = isian("Rating", f == null ? "" : f.getRating());
        JTextField poster = isian("Poster", "");
        JTextArea sinopsis = Tema.isian(new JTextArea(f == null ? "" : f.getSinopsis(), 6, 20), "Sinopsis");
        sinopsis.setLineWrap(true);
        sinopsis.setWrapStyleWord(true);
        JScrollPane gulir = new JScrollPane(sinopsis);
        gulir.setBorder(null);
        gulir.setOpaque(false);
        Tema.gulir(gulir.getVerticalScrollBar());

        Tombol simpan = new Tombol("Simpan", Tombol.Gaya.UTAMA, () -> {});
        simpan.setName("simpan");
        simpan.addActionListener(e -> {
            Map<String, Object> m = new LinkedHashMap<>();
            m.put("judul", judul.getText().trim());
            m.put("tahun", tahun.getText().trim().isEmpty() ? null : tahun.getText().trim());
            m.put("genre", genre.getText().trim());
            m.put("durasi_menit", durasi.getText().trim());
            m.put("rating", rating.getText().trim());
            m.put("sinopsis", sinopsis.getText().trim());
            if (!poster.getText().isBlank()) m.put("poster_url", poster.getText().trim());
            jalankan(simpan, () -> repo.simpanFilm(f == null ? null : f.getId(), m), this::selesai);
        });
        JPanel kotak = Tema.kolom(18, Tema.berlabel("Judul", judul),
                Tema.wadah(new TataLetak.Kisi(200, 16), Tema.berlabel("Tahun", tahun), Tema.berlabel("Genre, contoh Drama / Keluarga", genre),
                        Tema.berlabel("Durasi dalam menit", durasi), Tema.berlabel("Batas usia, contoh 13+", rating)),
                Tema.berlabel("Sinopsis", gulir), Tema.berlabel(f == null ? "Alamat gambar poster (boleh kosong)"
                        : "Alamat gambar poster baru (kosongkan jika tidak diganti)", poster),
                Tema.alir(12, simpan, new Tombol("Batal", Tombol.Gaya.BIASA, this::muat)));
        isi.removeAll();
        isi.add(Tema.judulBesar(f == null ? "Tambah film" : "Ubah " + f.getJudul()));
        isi.add(kotak);
        segarkan();
        keAtas();
    }

    private static JTextField isian(String nama, String nilai) { return Tema.isian(new JTextField(nilai), nama); }
}
