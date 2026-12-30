package lokik.model;

import java.time.LocalDate;
import java.util.Map;

/** Ringkasan penjualan pada rentang tanggal tertentu. */
public class Laporan implements Cetakable {
    private final LocalDate dari;
    private final LocalDate sampai;
    private final long pendapatan;
    private final long pengembalian;
    private final int tiket;
    private final int pesanan;
    private final Map<LocalDate, Long> harian;
    private final Map<String, Integer> filmTerlaris;
    private final Map<String, Double> keterisian;

    public Laporan(LocalDate dari, LocalDate sampai, long pendapatan, long pengembalian, int tiket, int pesanan,
                   Map<LocalDate, Long> harian, Map<String, Integer> filmTerlaris, Map<String, Double> keterisian) {
        this.dari = dari;
        this.sampai = sampai;
        this.pendapatan = pendapatan;
        this.pengembalian = pengembalian;
        this.tiket = tiket;
        this.pesanan = pesanan;
        this.harian = harian;
        this.filmTerlaris = filmTerlaris;
        this.keterisian = keterisian;
    }

    public LocalDate getDari() { return dari; }
    public LocalDate getSampai() { return sampai; }
    public long getPendapatan() { return pendapatan; }
    public long getPengembalian() { return pengembalian; }
    public int getTiket() { return tiket; }
    public int getPesanan() { return pesanan; }
    public Map<LocalDate, Long> getHarian() { return harian; }
    public Map<String, Integer> getFilmTerlaris() { return filmTerlaris; }
    public Map<String, Double> getKeterisian() { return keterisian; }

    @Override public String namaBerkas() { return "laporan-" + dari + "-" + sampai; }

    @Override public String cetak() {
        StringBuilder sb = new StringBuilder("LAPORAN PENJUALAN LOKIK.ID\n");
        sb.append(Format.tanggal(dari)).append(" sampai ").append(Format.tanggal(sampai)).append("\n\n");
        sb.append("Pendapatan        : ").append(Format.rupiah(pendapatan)).append('\n');
        sb.append("Dana dikembalikan : ").append(Format.rupiah(pengembalian)).append('\n');
        sb.append("Tiket terjual     : ").append(tiket).append('\n');
        sb.append("Pesanan lunas     : ").append(pesanan).append("\n\nPENDAPATAN HARIAN\n");
        harian.forEach((t, n) -> sb.append(String.format("%-18s %s%n", Format.tanggal(t), Format.rupiah(n))));
        sb.append("\nFILM TERLARIS\n");
        filmTerlaris.forEach((f, n) -> sb.append(String.format("%-42s %d tiket%n", f, n)));
        sb.append("\nKETERISIAN STUDIO\n");
        keterisian.forEach((s, p) -> sb.append(String.format("%-42s %s%n", s, Format.persen(p))));
        return sb.toString();
    }
}
