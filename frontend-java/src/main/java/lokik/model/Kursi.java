package lokik.model;

public class Kursi {
    private final int id;
    private final String kode;
    private final String baris;
    private final int nomor;
    private final boolean tersedia;

    public Kursi(int id, String kode, String baris, int nomor, boolean tersedia) {
        this.id = id;
        this.kode = kode;
        this.baris = baris;
        this.nomor = nomor;
        this.tersedia = tersedia;
    }

    public int getId() { return id; }
    public String getKode() { return kode; }
    public String getBaris() { return baris; }
    public int getNomor() { return nomor; }
    /** False jika kursi sudah dipesan orang lain atau ditandai rusak. */
    public boolean isTersedia() { return tersedia; }
}
