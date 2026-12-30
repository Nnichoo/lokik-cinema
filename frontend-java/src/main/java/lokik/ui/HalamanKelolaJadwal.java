package lokik.ui;

import java.time.DateTimeException;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.time.LocalTime;
import javax.swing.JComboBox;
import javax.swing.JPanel;
import javax.swing.JTextField;
import lokik.model.Film;
import lokik.model.Format;
import lokik.model.Jadwal;
import lokik.model.Menu;
import lokik.model.Studio;
import lokik.net.LokikRepository.PanelAdmin;

/** Admin membuat, mengisi otomatis, dan menonaktifkan jadwal tayang. */
class HalamanKelolaJadwal extends Halaman {
    private static final long serialVersionUID = 1L;
    private int halaman = 1;

    HalamanKelolaJadwal(Aplikasi app) { super(app); }

    @Override protected Menu menu() { return Menu.KELOLA_JADWAL; }

    @Override protected void muat() { ambil(() -> repo.panelAdmin(halaman), this::susun); }

    private void susun(PanelAdmin p) {
        Tombol isiOtomatis = new Tombol("Isi 7 hari ke depan", Tombol.Gaya.BIASA, () -> {});
        isiOtomatis.addActionListener(e -> jalankan(isiOtomatis, repo::isiJadwalSepekan, this::selesai));
        isi.add(Tema.wadah(new TataLetak.Jajar(16, true, 1, 0), Tema.judulBesar("Kelola jadwal"), isiOtomatis));
        isi.add(form(p));
        JPanel daftar = Tema.kolom(10);
        for (Jadwal j : p.jadwal.isi) daftar.add(baris(j));
        isi.add(p.jadwal.isi.isEmpty() ? Tema.teks("Belum ada jadwal.") : daftar);
        isi.add(pindah(halaman, p.jadwal.jumlahHalaman, n -> { halaman = n; keAtas(); muat(); }));
    }

    private JPanel form(PanelAdmin p) {
        JComboBox<Film> film = Tema.pilihan(new JComboBox<>(), "Film");
        p.film.stream().filter(Film::isAktif).forEach(film::addItem);
        JComboBox<Studio> studio = Tema.pilihan(new JComboBox<>(), "Studio");
        p.studio.stream().filter(Studio::isAktif).forEach(studio::addItem);
        JComboBox<String> tanggal = Tema.pilihan(new JComboBox<>(), "Tanggal");
        LocalDate awal = LocalDate.now();
        for (int i = 0; i < 30; i++) tanggal.addItem(Format.tanggal(awal.plusDays(i)));
        JTextField jam = Tema.isian(new JTextField("19.00"), "Jam");
        JTextField harga = Tema.isian(new JTextField("50000"), "Harga dasar");
        Tombol tambah = new Tombol("Tambah jadwal", Tombol.Gaya.UTAMA, () -> {});
        tambah.setName("tambah-jadwal");
        tambah.addActionListener(e -> {
            LocalDateTime mulai;
            long nilai;
            try {
                mulai = awal.plusDays(tanggal.getSelectedIndex()).atTime(LocalTime.parse(jam.getText().trim().replace('.', ':')));
                nilai = Long.parseLong(harga.getText().replaceAll("[Rp.\\s]", ""));
            } catch (DateTimeException | NumberFormatException salah) {
                app.beriTahu("Tulis jam seperti 19.00 dan harga dengan angka saja.", false);
                return;
            }
            Film f = (Film) film.getSelectedItem();
            Studio s = (Studio) studio.getSelectedItem();
            if (f == null || s == null) {
                app.beriTahu("Pilih film dan studio yang aktif.", false);
                return;
            }
            jalankan(tambah, () -> repo.tambahJadwal(f.getId(), s.getId(), mulai, nilai), this::selesai);
        });
        return Tema.kartu(Tema.PANEL, 24, new TataLetak.Kolom(18), Tema.subjudul("Jadwal baru"),
                Tema.wadah(new TataLetak.Kisi(300, 16), Tema.berlabel("Film", film), Tema.berlabel("Studio", studio), Tema.berlabel("Tanggal", tanggal),
                        Tema.berlabel("Jam mulai", jam), Tema.berlabel("Harga dasar (Rp)", harga), Tema.berlabel(" ", tambah)));
    }

    private JPanel baris(Jadwal j) {
        String pesanan = j.getJumlahPesanan() == 0 ? "Belum ada pesanan" : j.getJumlahPesanan() + " pesanan";
        JPanel b = Tema.kartu(Tema.PANEL, 14, new TataLetak.Jajar(18, true, 0, 3, 1, 0), new Poster(j.getFilm(), 48),
                Tema.kolom(3, Tema.subjudul(j.getFilm().getJudul()),
                        Tema.redup(Format.hariTanggal(j.getMulai()) + ", " + Format.jam(j.getMulai()) + " sampai " + Format.jam(j.getSelesai())
                                + "  |  " + j.getStudio())),
                Tema.kolom(3, Tema.teks(Format.rupiah(j.getHargaTiket())), Tema.redup(pesanan)),
                Tema.label(j.isAktif() ? "Aktif" : "Nonaktif", Tema.tebal(14), j.isAktif() ? Tema.BAIK : Tema.REDUP));
        if (j.getMulai().isAfter(LocalDateTime.now())) b.add(tombolStatus(j));
        return b;
    }

    private Tombol tombolStatus(Jadwal j) {
        Tombol[] t = new Tombol[1];
        Runnable ubah = () -> jalankan(t[0], () -> repo.ubahStatusJadwal(j.getId(), !j.isAktif(), j.getJumlahPesanan() > 0), this::selesai);
        // Jadwal yang sudah ada pembelinya ikut membatalkan pesanan, jadi admin harus menekan dua kali.
        t[0] = j.isAktif() && j.getJumlahPesanan() > 0
                ? Tombol.denganKonfirmasi("Nonaktifkan", "Ya, batalkan " + j.getJumlahPesanan() + " pesanan", ubah)
                : new Tombol(j.isAktif() ? "Nonaktifkan" : "Aktifkan", Tombol.Gaya.BIASA, ubah);
        t[0].setName("status-" + j.getId());
        return t[0];
    }

    private void selesai(String pesan) {
        app.beriTahu(pesan, true);
        muat();
    }

    /** Tombol halaman sebelumnya dan berikutnya. Dipakai juga oleh daftar pesanan. */
    static JPanel pindah(int kini, int jumlah, java.util.function.IntConsumer ke) {
        JPanel p = Tema.wadah(new TataLetak.Jajar(12, true));
        if (jumlah <= 1) return p;
        Tombol lalu = new Tombol("Sebelumnya", Tombol.Gaya.BIASA, () -> ke.accept(kini - 1));
        Tombol lanjut = new Tombol("Berikutnya", Tombol.Gaya.BIASA, () -> ke.accept(kini + 1));
        lalu.setEnabled(kini > 1);
        lanjut.setEnabled(kini < jumlah);
        p.add(lalu);
        p.add(Tema.redup("Halaman " + kini + " dari " + jumlah));
        p.add(lanjut);
        return p;
    }
}
