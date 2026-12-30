package lokik.net;

import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import lokik.model.Film;
import lokik.model.Jadwal;
import lokik.model.Kursi;
import lokik.model.Laporan;
import lokik.model.Pemesanan;
import lokik.model.Pengguna;
import lokik.model.StatusPemesanan;
import lokik.model.Studio;
import lokik.model.TransaksiSaldo;

/**
 * Semua data yang dibutuhkan halaman diambil lewat kelas ini. Isinya hanya menerjemahkan JSON menjadi objek model.
 * Aturan bisnis (harga akhir, kursi bentrok, saldo, hak akses) diperiksa backend.
 */
public class LokikRepository {
    private final ApiClient api;

    public LokikRepository(ApiClient api) { this.api = api; }

    // ---------- bentuk jawaban yang berisi lebih dari satu hal ----------
    public static class Katalog {
        public final Map<LocalDate, String> hari = new LinkedHashMap<>();
        public List<String> genre;
        public List<Film> film;
    }

    public static class DenahKursi {
        public Jadwal jadwal;
        public List<Kursi> kursi;
        /** Id pesanan yang belum dibayar, atau null. */
        public Integer tertunda;
    }

    public static class Rekening {
        public long saldo;
        public List<TransaksiSaldo> riwayat;
    }

    public static class Lembar<T> {
        public List<T> isi;
        public int jumlahHalaman;
        public int jumlahData;
    }

    public static class HasilTiket {
        public Pemesanan pesanan;
        /** sah, terlalu-awal, dipakai, selesai, belum-bayar, atau batal. */
        public String keadaan;
    }

    public static class PanelAdmin {
        public List<Film> film;
        public List<Studio> studio;
        public Lembar<Jadwal> jadwal;
    }

    // ---------- akun ----------
    public Pengguna masuk(String email, String sandi) throws ApiException {
        return simpanToken(api.post("/login", isi("email", email, "password", sandi)));
    }

    public Pengguna daftar(String nama, String email, String sandi, String ulangi) throws ApiException {
        return simpanToken(api.post("/register",
                isi("nama", nama, "email", email, "password", sandi, "password_confirmation", ulangi)));
    }

    private Pengguna simpanToken(Object jawaban) {
        Data d = new Data(jawaban);
        api.setToken(d.teks("token"));
        return kePengguna(d.objek("pengguna"));
    }

    public void keluar() {
        try {
            if (api.isMasuk()) api.post("/logout", isi());
        } catch (ApiException e) {
            // Tidak apa-apa: token di aplikasi tetap dihapus dan token di server kedaluwarsa sendiri.
        } finally {
            api.setToken(null);
        }
    }

    public Rekening rekening() throws ApiException {
        Data d = new Data(api.get("/saldo"));
        Rekening r = new Rekening();
        r.saldo = d.uang("saldo");
        r.riwayat = d.daftar("riwayat", t -> new TransaksiSaldo(t.teks("keterangan"), t.teks("film"),
                t.uang("jumlah"), t.uang("saldo_setelah"), t.waktu("waktu")));
        return r;
    }

    /** Kunci yang sama hanya diproses satu kali, jadi permintaan yang terkirim ulang tidak menambah saldo dua kali. */
    public String topUp(long nominal, String kunci) throws ApiException {
        return pesan(api.post("/saldo/topup", isi("nominal", nominal, "request_key", kunci)));
    }

    // ---------- film, jadwal, kursi ----------
    public Katalog katalog(String cari, String genre, LocalDate hari) throws ApiException {
        Data d = new Data(api.get("/films?cari=" + url(cari) + "&genre=" + url(genre)
                + "&hari=" + (hari == null ? "" : hari)));
        Katalog k = new Katalog();
        d.daftar("hari", h -> k.hari.put(h.tanggal("tanggal"), h.teks("label")));
        k.genre = d.daftarTeks("genre");
        k.film = d.daftar("film", LokikRepository::keFilm);
        return k;
    }

    public Film film(int id) throws ApiException { return keFilm(new Data(api.get("/films/" + id))); }

    public DenahKursi denah(int jadwalId) throws ApiException {
        Data d = new Data(api.get("/jadwal/" + jadwalId + "/kursi"));
        DenahKursi h = new DenahKursi();
        h.jadwal = keJadwal(d.objek("jadwal"), keFilm(d.objek("film")));
        h.kursi = d.daftar("kursi", k -> new Kursi(k.angka("id"), k.teks("kode"), k.teks("baris"), k.angka("nomor"),
                k.benar("tersedia")));
        h.tertunda = d.ada("tertunda") ? d.angka("tertunda") : null;
        return h;
    }

    // ---------- pemesanan ----------
    public Pemesanan tahanKursi(int jadwalId, List<Integer> kursiIds, boolean cukupUmur) throws ApiException {
        Map<String, Object> m = isi("kursi", kursiIds);
        if (cukupUmur) m.put("usia", true);
        return kePemesanan(new Data(api.post("/jadwal/" + jadwalId + "/pesan", m)));
    }

    public List<Pemesanan> pesananSaya(boolean riwayat) throws ApiException {
        return Data.daftar(api.get("/pesanan" + (riwayat ? "?lihat=lalu" : "")), LokikRepository::kePemesanan);
    }

    public Pemesanan pesanan(int id) throws ApiException {
        return kePemesanan(new Data(api.get("/pesanan/" + id)));
    }

    public String bayar(int pesananId, String kunci) throws ApiException {
        return pesan(api.post("/pesanan/" + pesananId + "/bayar", isi("request_key", kunci)));
    }

    public String lepas(int pesananId) throws ApiException {
        return pesan(api.post("/pesanan/" + pesananId + "/lepas", isi()));
    }

    public String batalkan(int pesananId) throws ApiException {
        return pesan(api.post("/pesanan/" + pesananId + "/batal", isi()));
    }

    // ---------- petugas ----------
    public HasilTiket periksaTiket(String kode) throws ApiException {
        Data d = new Data(api.get("/tiket?kode=" + url(kode)));
        HasilTiket h = new HasilTiket();
        h.pesanan = kePemesanan(d);
        h.keadaan = d.teks("keadaan");
        return h;
    }

    public String izinkanMasuk(String kode) throws ApiException {
        return pesan(api.post("/tiket/masuk", isi("kode", kode)));
    }

    // ---------- admin ----------
    public PanelAdmin panelAdmin(int halaman) throws ApiException {
        Data d = new Data(api.get("/admin?jadwal=" + halaman));
        PanelAdmin p = new PanelAdmin();
        p.film = d.daftar("film", LokikRepository::keFilm);
        p.studio = d.daftar("studio", LokikRepository::keStudio);
        p.jadwal = new Lembar<>();
        p.jadwal.isi = d.daftar("jadwal", j -> keJadwal(j, keFilm(j.objek("film"))));
        p.jadwal.jumlahHalaman = d.angka("halaman");
        return p;
    }

    /** Film baru jika id null, selain itu film yang sudah ada diperbarui. */
    public String simpanFilm(Integer id, Map<String, Object> isian) throws ApiException {
        return pesan(id == null ? api.post("/admin/films", isian) : api.put("/admin/films/" + id, isian));
    }

    public String ubahStatusFilm(int id) throws ApiException {
        return pesan(api.patch("/admin/films/" + id + "/toggle", isi()));
    }

    public String tambahJadwal(int filmId, int studioId, LocalDateTime mulai, long hargaDasar) throws ApiException {
        return pesan(api.post("/admin/jadwal", isi("film_id", filmId, "studio_id", studioId,
                "mulai_at", mulai.format(DateTimeFormatter.ofPattern("yyyy-MM-dd HH:mm")), "harga_dasar", hargaDasar)));
    }

    public String isiJadwalSepekan() throws ApiException { return pesan(api.post("/admin/jadwal/isi", isi())); }

    public String ubahStatusJadwal(int id, boolean aktif, boolean batalkanPesanan) throws ApiException {
        return pesan(api.patch("/admin/jadwal/" + id + "/toggle",
                isi("aktif", aktif, "batalkan_pesanan", batalkanPesanan)));
    }

    public Lembar<Pemesanan> semuaPesanan(String cari, String status, int halaman) throws ApiException {
        Data d = new Data(api.get("/admin/pesanan?cari=" + url(cari) + "&status=" + url(status) + "&page=" + halaman));
        Lembar<Pemesanan> h = new Lembar<>();
        h.isi = d.daftar("pesanan", LokikRepository::kePemesanan);
        h.jumlahHalaman = d.angka("halaman");
        h.jumlahData = d.angka("jumlah");
        return h;
    }

    public Laporan laporan(LocalDate dari, LocalDate sampai) throws ApiException {
        Data d = new Data(api.get("/admin/laporan?dari=" + dari + "&sampai=" + sampai));
        Map<LocalDate, Long> harian = new LinkedHashMap<>();
        Map<String, Integer> film = new LinkedHashMap<>();
        Map<String, Double> studio = new LinkedHashMap<>();
        d.daftar("harian", h -> harian.put(h.tanggal("tanggal"), h.uang("total")));
        d.daftar("film", f -> film.put(f.teks("judul"), f.angka("tiket")));
        d.daftar("studio", s -> studio.put(s.teks("nama"), s.pecahan("persen")));
        return new Laporan(d.tanggal("dari"), d.tanggal("sampai"), d.uang("pendapatan"), d.uang("refund"),
                d.angka("tiket"), d.angka("pesanan"), harian, film, studio);
    }

    // ---------- JSON menjadi objek model ----------
    private static Pengguna kePengguna(Data d) {
        return Pengguna.buat(d.angka("id"), d.teks("nama"), d.teks("email"), d.teks("role"), d.uang("saldo"));
    }

    private static Film keFilm(Data d) {
        Film f = new Film(d.angka("id"), d.teks("judul"), d.ada("tahun") ? d.angka("tahun") : null, d.teks("genre"),
                d.angka("durasi"), d.teks("rating"), d.benar("dewasa"), d.teks("sinopsis"), d.teksAtauNull("poster"),
                d.teks("warna"), d.benar("aktif"));
        f.setJadwal(d.daftar("jadwal", j -> keJadwal(j, f)));
        return f;
    }

    private static Studio keStudio(Data d) {
        return Studio.buat(d.angka("id"), d.teks("bioskop"), d.teks("nama"), d.teks("tipe"), d.angka("baris"),
                d.angka("kolom"), d.benar("aktif"));
    }

    private static Jadwal keJadwal(Data d, Film film) {
        return new Jadwal(d.angka("id"), film, keStudio(d.objek("studio")), d.waktu("mulai"), d.waktu("selesai"),
                d.uang("harga_dasar"), d.benar("aktif"), d.angka("sisa"), d.angka("pesanan"));
    }

    private static Pemesanan kePemesanan(Data d) {
        return new Pemesanan(d.angka("id"), d.teks("kode"), StatusPemesanan.valueOf(d.teks("status")),
                d.teks("keterangan"), d.uang("total"), d.angka("sisa_detik"), d.waktu("terpakai"),
                d.daftarTeks("kursi"), keJadwal(d.objek("jadwal"), keFilm(d.objek("film"))), d.teks("pemesan"),
                d.daftarTeks("qr"));
    }

    // ---------- alat kecil ----------
    private static String pesan(Object jawaban) { return new Data(jawaban).teks("pesan"); }

    private static String url(String s) { return URLEncoder.encode(s == null ? "" : s, StandardCharsets.UTF_8); }

    private static Map<String, Object> isi(Object... pasangan) {
        Map<String, Object> m = new LinkedHashMap<>();
        for (int i = 0; i < pasangan.length; i += 2) m.put((String) pasangan[i], pasangan[i + 1]);
        return m;
    }
}
