package lokik.model;

import java.util.List;

/**
 * Kelas abstrak untuk semua jenis akun. Data yang sama (id, nama, email) disimpan di sini,
 * sedangkan peran, sapaan, dan menu wajib ditentukan oleh tiap subclass.
 */
public abstract class Pengguna {
    private final int id;
    private final String nama;
    private final String email;

    protected Pengguna(int id, String nama, String email) {
        this.id = id;
        this.nama = nama;
        this.email = email;
    }

    public int getId() { return id; }
    public String getNama() { return nama; }
    public String getEmail() { return email; }

    public abstract String getPeran();
    public abstract String sapaan();

    /** Menu yang boleh dibuka. Isian pertama menjadi halaman awal setelah masuk. */
    public abstract List<Menu> getMenu();

    /** Factory: memilih subclass sesuai peran yang dikirim server. */
    public static Pengguna buat(int id, String nama, String email, String peran, long saldo) {
        switch (peran) {
            case "ADMIN":     return new Admin(id, nama, email);
            case "PETUGAS":   return new Petugas(id, nama, email);
            case "PELANGGAN": return new Pelanggan(id, nama, email, saldo);
            default: throw new IllegalArgumentException("Peran tidak dikenal: " + peran);
        }
    }
}
