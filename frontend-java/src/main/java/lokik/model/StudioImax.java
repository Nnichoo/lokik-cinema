package lokik.model;

/** Studio IMAX: harga dasar dikali 2.0. */
public class StudioImax extends Studio {
    public StudioImax(int id, String bioskop, String nama, int baris, int kolom, boolean aktif) {
        super(id, bioskop, nama, baris, kolom, aktif);
    }

    @Override public String getTipe() { return "IMAX"; }
    @Override public double getPengali() { return 2.0; }
}
