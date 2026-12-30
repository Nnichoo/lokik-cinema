package lokik.model;

/** Daftar halaman utama yang bisa muncul di bilah atas aplikasi. */
public enum Menu {
    FILM("Film"),
    PESANAN("Tiket saya"),
    SALDO("Saldo"),
    PERIKSA_TIKET("Periksa tiket"),
    KELOLA_FILM("Kelola film"),
    KELOLA_JADWAL("Kelola jadwal"),
    SEMUA_PESANAN("Semua pesanan"),
    LAPORAN("Laporan");

    private final String label;

    Menu(String label) { this.label = label; }

    public String getLabel() { return label; }
}
