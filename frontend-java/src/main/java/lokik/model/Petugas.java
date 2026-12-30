package lokik.model;

import java.util.List;

/** Petugas pintu studio. Hanya memeriksa tiket. */
public class Petugas extends Pengguna {
    public Petugas(int id, String nama, String email) {
        super(id, nama, email);
    }

    @Override public String getPeran() { return "Petugas"; }
    @Override public String sapaan() { return "Selamat bertugas, " + getNama() + "."; }
    @Override public List<Menu> getMenu() { return List.of(Menu.PERIKSA_TIKET, Menu.FILM); }
}
