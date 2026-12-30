package lokik.model;

import java.util.List;

/** Akun pembeli tiket. Satu-satunya jenis akun yang memiliki saldo. */
public class Pelanggan extends Pengguna {
    private long saldo;

    public Pelanggan(int id, String nama, String email, long saldo) {
        super(id, nama, email);
        this.saldo = saldo;
    }

    public long getSaldo() { return saldo; }
    public void setSaldo(long saldo) { this.saldo = saldo; }

    @Override public String getPeran() { return "Pelanggan"; }
    @Override public String sapaan() { return "Halo, " + getNama() + ". Mau nonton apa hari ini?"; }
    @Override public List<Menu> getMenu() { return List.of(Menu.FILM, Menu.PESANAN, Menu.SALDO); }
}
