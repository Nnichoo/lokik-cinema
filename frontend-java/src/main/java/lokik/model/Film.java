package lokik.model;

import java.util.List;

public class Film {
    private final int id;
    private final String judul;
    private final Integer tahun;
    private final String genre;
    private final int durasi;
    private final String rating;
    private final boolean dewasa;
    private final String sinopsis;
    private final String poster;
    private final String warna;
    private final boolean aktif;
    private List<Jadwal> jadwal = List.of();

    public Film(int id, String judul, Integer tahun, String genre, int durasi, String rating, boolean dewasa,
                String sinopsis, String poster, String warna, boolean aktif) {
        this.id = id;
        this.judul = judul;
        this.tahun = tahun;
        this.genre = genre;
        this.durasi = durasi;
        this.rating = rating;
        this.dewasa = dewasa;
        this.sinopsis = sinopsis;
        this.poster = poster;
        this.warna = warna;
        this.aktif = aktif;
    }

    public int getId() { return id; }
    public String getJudul() { return judul; }
    /** Null jika tahun belum diisi admin. */
    public Integer getTahun() { return tahun; }
    public String getGenre() { return genre; }
    public int getDurasi() { return durasi; }
    public String getRating() { return rating; }
    /** Film 17+ meminta pernyataan umur saat kursi dipesan. */
    public boolean isDewasa() { return dewasa; }
    public String getSinopsis() { return sinopsis; }
    /** Alamat gambar poster, atau null jika film belum punya poster. */
    public String getPoster() { return poster; }
    /** Warna latar yang cocok dengan poster, misalnya #14331f. */
    public String getWarna() { return warna; }
    public boolean isAktif() { return aktif; }

    public List<Jadwal> getJadwal() { return jadwal; }
    public void setJadwal(List<Jadwal> jadwal) { this.jadwal = List.copyOf(jadwal); }

    public String durasiTeks() {
        int jam = durasi / 60, menit = durasi % 60;
        return jam == 0 ? menit + " menit" : jam + " jam" + (menit == 0 ? "" : " " + menit + " menit");
    }

    @Override public String toString() { return judul; }
}
