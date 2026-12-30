package lokik.ui;

import java.awt.Dimension;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.util.List;
import javax.swing.JPanel;
import javax.swing.JPasswordField;
import javax.swing.JTextField;
import lokik.model.Film;
import lokik.model.Menu;
import lokik.model.Pengguna;

/** Halaman masuk dan daftar akun. */
class HalamanMasuk extends Halaman {
    private static final long serialVersionUID = 1L;
    private final JTextField nama = Tema.isian(new JTextField(), "Nama");
    private final JTextField email = Tema.isian(new JTextField(), "Email");
    private final JPasswordField sandi = Tema.isian(new JPasswordField(), "Kata sandi");
    private final JPasswordField ulangi = Tema.isian(new JPasswordField(), "Ulangi kata sandi");
    private final Barisan barisan = new Barisan();
    private boolean daftar;

    HalamanMasuk(Aplikasi app) { super(app); }

    @Override protected void muat() {
        susun();
        // Poster hanya hiasan, jadi kegagalannya tidak perlu diberitahukan.
        ambilDiam(() -> repo.katalog("", "", null), k -> barisan.isi(k.film));
    }

    private void susun() {
        Tombol kirim = new Tombol(daftar ? "Buat akun" : "Masuk", Tombol.Gaya.UTAMA, () -> {});
        kirim.setName("kirim");
        kirim.addActionListener(e -> kirim(kirim));
        for (JTextField k : List.of(nama, email, sandi, ulangi)) {
            for (java.awt.event.ActionListener a : k.getActionListeners()) k.removeActionListener(a);
            k.addActionListener(e -> kirim.doClick());
        }
        JPanel form = Tema.kolom(18);
        form.add(Tema.judulBesar(daftar ? "Buat akun baru" : "Masuk ke Lokik.Id"));
        form.add(Tema.paragraf(daftar ? "Akun baru langsung mendapat saldo virtual Rp500.000."
                : "Pesan kursi bioskop dan simpan tiketnya di sini.", Tema.biasa(16), Tema.REDUP));
        if (daftar) form.add(Tema.berlabel("Nama", nama));
        form.add(Tema.berlabel("Email", email));
        form.add(Tema.berlabel(daftar ? "Kata sandi, minimal 8 karakter" : "Kata sandi", sandi));
        if (daftar) form.add(Tema.berlabel("Ulangi kata sandi", ulangi));
        form.add(kirim);
        Tombol ganti = new Tombol(daftar ? "Sudah punya akun? Masuk" : "Belum punya akun? Daftar", Tombol.Gaya.TAUTAN, () -> {
            daftar = !daftar;
            susun();
        });
        ganti.setName("ganti");
        form.add(Tema.alir(24, ganti, new Tombol("Lihat film dulu", Tombol.Gaya.TAUTAN, () -> app.buka(Menu.FILM))));
        isi.removeAll();
        isi.add(Tema.wadah(new TataLetak.Jajar(72, true, 5, 6), form, barisan));
        segarkan();
    }

    private void kirim(Tombol tombol) {
        String e = email.getText().trim(), s = new String(sandi.getPassword()), u = new String(ulangi.getPassword());
        jalankan(tombol, () -> daftar ? repo.daftar(nama.getText().trim(), e, s, u) : repo.masuk(e, s), (Pengguna p) -> {
            sandi.setText("");
            ulangi.setText("");
            app.masukSebagai(p);
        });
    }

    /** Deretan poster di sisi kanan, kolom tengahnya digeser supaya tidak kaku. */
    private static final class Barisan extends JPanel {
        private static final long serialVersionUID = 1L;
        private static final int JARAK = 16;

        Barisan() {
            super(null);
            setOpaque(false);
        }

        void isi(List<Film> film) {
            removeAll();
            for (Film f : film) {
                if (f.getPoster() != null && getComponentCount() < 9) add(new Poster(f, 0));
            }
            revalidate();
            repaint();
        }

        @Override public Dimension getPreferredSize() {
            // Tepat dua poster ke bawah, supaya kolom kiri dan kanan tidak terpotong.
            return new Dimension(500, ((getWidth() > 0 ? getWidth() : 500) - JARAK * 2) / 3 * 3 + JARAK);
        }

        @Override public void doLayout() {
            int l = (getWidth() - JARAK * 2) / 3, t = l * 3 / 2;
            for (int i = 0; i < getComponentCount(); i++) {
                int k = i % 3, b = i / 3;
                getComponent(i).setBounds(k * (l + JARAK), b * (t + JARAK) - (k == 1 ? t / 2 : 0), l, t);
            }
        }

        @Override protected void paintChildren(Graphics g) {
            Graphics2D g2 = Tema.halus(g);
            g2.clip(new java.awt.geom.RoundRectangle2D.Float(0, 0, getWidth(), getHeight(), 20, 20));
            super.paintChildren(g2);
            g2.dispose();
        }
    }
}
