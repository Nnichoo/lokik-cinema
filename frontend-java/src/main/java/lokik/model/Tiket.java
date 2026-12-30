package lokik.model;

/** E-ticket dari pesanan yang sudah lunas. */
public class Tiket implements Cetakable {
    private final Pemesanan pesanan;

    public Tiket(Pemesanan pesanan) {
        if (pesanan.getStatus() != StatusPemesanan.PAID) {
            throw new IllegalArgumentException("Tiket hanya terbit untuk pesanan yang sudah dibayar.");
        }
        this.pesanan = pesanan;
    }

    @Override public String namaBerkas() { return "tiket-" + pesanan.getKode(); }

    @Override public String cetak() {
        Jadwal j = pesanan.getJadwal();
        return "============ E-TICKET LOKIK.ID ============\n"
             + "Kode    : " + pesanan.getKode() + "\n"
             + "Film    : " + pesanan.getFilm().getJudul() + "\n"
             + "Bioskop : " + j.getStudio().getBioskop() + "\n"
             + "Studio  : " + j.getStudio() + "\n"
             + "Tayang  : " + Format.hariTanggal(j.getMulai()) + ", " + Format.jam(j.getMulai()) + "\n"
             + "Kursi   : " + String.join(", ", pesanan.getKursi()) + "\n"
             + "Total   : " + Format.rupiah(pesanan.getTotal()) + "\n"
             + "Status  : " + pesanan.getKeterangan() + "\n"
             + "===========================================\n"
             + "Tunjukkan kode ini kepada petugas di pintu studio.\n";
    }
}
