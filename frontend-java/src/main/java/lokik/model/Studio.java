package lokik.model;

/** Kelas abstrak studio. Tiap tipe studio menentukan pengali harganya sendiri (polimorfisme). */
public abstract class Studio {
    private final int id;
    private final String bioskop;
    private final String nama;
    private final int baris;
    private final int kolom;
    private final boolean aktif;

    protected Studio(int id, String bioskop, String nama, int baris, int kolom, boolean aktif) {
        this.id = id;
        this.bioskop = bioskop;
        this.nama = nama;
        this.baris = baris;
        this.kolom = kolom;
        this.aktif = aktif;
    }

    public abstract String getTipe();
    public abstract double getPengali();

    /** Harga satu kursi. Rumusnya sama untuk semua studio, pengalinya berasal dari subclass. */
    public long hitungHarga(long hargaDasar) {
        return Math.round(hargaDasar * getPengali());
    }

    public int getId() { return id; }
    public String getBioskop() { return bioskop; }
    public String getNama() { return nama; }
    public int getBaris() { return baris; }
    public int getKolom() { return kolom; }
    public boolean isAktif() { return aktif; }

    /** Factory: membuat objek studio sesuai tipe dari server. */
    public static Studio buat(int id, String bioskop, String nama, String tipe, int baris, int kolom, boolean aktif) {
        switch (tipe) {
            case "IMAX":     return new StudioImax(id, bioskop, nama, baris, kolom, aktif);
            case "PREMIERE": return new StudioPremiere(id, bioskop, nama, baris, kolom, aktif);
            case "REGULAR":  return new StudioRegular(id, bioskop, nama, baris, kolom, aktif);
            default: throw new IllegalArgumentException("Tipe studio tidak dikenal: " + tipe);
        }
    }

    /** Nama studio sering sudah memuat tipenya, misalnya "Studio IMAX". */
    @Override public String toString() {
        return nama.toLowerCase().contains(getTipe().toLowerCase()) ? nama : nama + ", " + getTipe();
    }
}
