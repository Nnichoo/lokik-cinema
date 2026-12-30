package lokik.model;

/** Studio biasa: harga dasar dikali 1.0. */
public class StudioRegular extends Studio {
    public StudioRegular(int id, String bioskop, String nama, int baris, int kolom, boolean aktif) {
        super(id, bioskop, nama, baris, kolom, aktif);
    }

    @Override public String getTipe() { return "REGULAR"; }
    @Override public double getPengali() { return 1.0; }
}
