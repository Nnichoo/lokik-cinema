package lokik.model;

import java.util.List;

/** Pengelola bioskop. */
public class Admin extends Pengguna {
    public Admin(int id, String nama, String email) {
        super(id, nama, email);
    }

    @Override public String getPeran() { return "Admin"; }
    @Override public String sapaan() { return "Panel admin, " + getNama() + "."; }
    @Override public List<Menu> getMenu() {
        return List.of(Menu.LAPORAN, Menu.KELOLA_FILM, Menu.KELOLA_JADWAL, Menu.SEMUA_PESANAN, Menu.PERIKSA_TIKET);
    }
}
