package lokik.model;

import java.time.LocalDateTime;
import java.util.List;

public class Pemesanan {
    private final int id;
    private final String kode;
    private final StatusPemesanan status;
    private final String keterangan;
    private final long total;
    private final int sisaDetik;
    private final LocalDateTime terpakai;
    private final List<String> kursi;
    private final Jadwal jadwal;
    private final String pemesan;
    private final List<String> qr;

    public Pemesanan(int id, String kode, StatusPemesanan status, String keterangan, long total, int sisaDetik,
                     LocalDateTime terpakai, List<String> kursi, Jadwal jadwal, String pemesan, List<String> qr) {
        this.id = id;
        this.kode = kode;
        this.status = status;
        this.keterangan = keterangan;
        this.total = total;
        this.sisaDetik = sisaDetik;
        this.terpakai = terpakai;
        this.kursi = List.copyOf(kursi);
        this.jadwal = jadwal;
        this.pemesan = pemesan;
        this.qr = List.copyOf(qr);
    }

    public int getId() { return id; }
    public String getKode() { return kode; }
    public StatusPemesanan getStatus() { return status; }
    /** Status dalam bahasa Indonesia, misalnya "Menunggu pembayaran". */
    public String getKeterangan() { return keterangan; }
    public long getTotal() { return total; }
    /** Sisa waktu bayar saat data diambil. Nol jika tidak menunggu pembayaran. */
    public int getSisaDetik() { return sisaDetik; }
    /** Waktu penonton masuk studio, atau null jika tiket belum dipakai. */
    public LocalDateTime getTerpakai() { return terpakai; }
    public List<String> getKursi() { return kursi; }
    public Jadwal getJadwal() { return jadwal; }
    public Film getFilm() { return jadwal.getFilm(); }
    public String getPemesan() { return pemesan; }
    /** Kode QR sebagai baris berisi 0 dan 1. Kosong jika pesanan belum dibayar. */
    public List<String> getQr() { return qr; }

    /** Tiket boleh dibatalkan sampai 60 menit sebelum film, selama sudah lunas dan belum dipakai. */
    public boolean bisaDibatalkan(LocalDateTime sekarang) {
        return status == StatusPemesanan.PAID && terpakai == null && !sekarang.isAfter(jadwal.getMulai().minusHours(1));
    }
}
