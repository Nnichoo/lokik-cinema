package lokik.model;

/** Studio premiere: harga dasar dikali 1.5. */
public class StudioPremiere extends Studio {
    public StudioPremiere(int id, String bioskop, String nama, int baris, int kolom, boolean aktif) {
        super(id, bioskop, nama, baris, kolom, aktif);
    }

    @Override public String getTipe() { return "PREMIERE"; }
    @Override public double getPengali() { return 1.5; }
}
