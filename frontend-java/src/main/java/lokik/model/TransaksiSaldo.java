package lokik.model;

import java.time.LocalDateTime;

/** Satu baris riwayat saldo: top-up, pembayaran, atau pengembalian dana. */
public class TransaksiSaldo {
    private final String keterangan;
    private final String film;
    private final long jumlah;
    private final long saldoSetelah;
    private final LocalDateTime waktu;

    public TransaksiSaldo(String keterangan, String film, long jumlah, long saldoSetelah, LocalDateTime waktu) {
        this.keterangan = keterangan;
        this.film = film;
        this.jumlah = jumlah;
        this.saldoSetelah = saldoSetelah;
        this.waktu = waktu;
    }

    public String getKeterangan() { return keterangan; }
    /** Kosong untuk top-up. */
    public String getFilm() { return film; }
    public long getJumlah() { return jumlah; }
    public long getSaldoSetelah() { return saldoSetelah; }
    public LocalDateTime getWaktu() { return waktu; }
}
