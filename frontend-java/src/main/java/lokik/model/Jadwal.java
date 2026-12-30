package lokik.model;

import java.time.LocalDate;
import java.time.LocalDateTime;

public class Jadwal {
    private final int id;
    private final Film film;
    private final Studio studio;
    private final LocalDateTime mulai;
    private final LocalDateTime selesai;
    private final long hargaDasar;
    private final boolean aktif;
    private final int sisaKursi;
    private final int jumlahPesanan;

    public Jadwal(int id, Film film, Studio studio, LocalDateTime mulai, LocalDateTime selesai, long hargaDasar,
                  boolean aktif, int sisaKursi, int jumlahPesanan) {
        this.id = id;
        this.film = film;
        this.studio = studio;
        this.mulai = mulai;
        this.selesai = selesai;
        this.hargaDasar = hargaDasar;
        this.aktif = aktif;
        this.sisaKursi = sisaKursi;
        this.jumlahPesanan = jumlahPesanan;
    }

    public int getId() { return id; }
    public Film getFilm() { return film; }
    public Studio getStudio() { return studio; }
    public LocalDateTime getMulai() { return mulai; }
    public LocalDateTime getSelesai() { return selesai; }
    public LocalDate getTanggal() { return mulai.toLocalDate(); }
    public long getHargaDasar() { return hargaDasar; }
    public boolean isAktif() { return aktif; }
    public int getSisaKursi() { return sisaKursi; }
    public int getJumlahPesanan() { return jumlahPesanan; }

    /** Harga per kursi. Studio yang menghitung, karena pengalinya berbeda tiap tipe. */
    public long getHargaTiket() { return studio.hitungHarga(hargaDasar); }
}
