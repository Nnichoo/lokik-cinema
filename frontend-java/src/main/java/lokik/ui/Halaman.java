package lokik.ui;

import java.awt.BorderLayout;
import java.awt.Component;
import java.awt.Container;
import java.awt.Dimension;
import java.awt.KeyboardFocusManager;
import java.awt.Rectangle;
import java.util.function.Consumer;
import javax.swing.BorderFactory;
import javax.swing.JButton;
import javax.swing.JPanel;
import javax.swing.JScrollPane;
import javax.swing.JViewport;
import javax.swing.ScrollPaneConstants;
import javax.swing.Scrollable;
import javax.swing.SwingUtilities;
import javax.swing.SwingWorker;
import lokik.model.Menu;
import lokik.net.ApiException;
import lokik.net.LokikRepository;

/**
 * Kelas abstrak untuk semua halaman. Bagian yang sama ditulis satu kali di sini: area gulir, pengambilan data di latar
 * belakang, tanda memuat, dan pesan gagal. Subclass hanya mengisi muat().
 */
abstract class Halaman extends JPanel {
    private static final long serialVersionUID = 1L;
    private static final int LEBAR_ISI = 1160;

    /** Pekerjaan yang menghubungi server, jadi boleh gagal. */
    interface Tugas<T> { T kerjakan() throws ApiException; }

    protected final transient Aplikasi app;
    protected final transient LokikRepository repo;
    protected final JPanel isi = new Isi();
    private boolean tertutup;
    /** Naik setiap kali data diminta. Jawaban untuk permintaan yang lebih lama diabaikan. */
    private int permintaan;
    private boolean memuat;

    protected Halaman(Aplikasi app) {
        super(new BorderLayout());
        this.app = app;
        this.repo = app.getRepo();
        setBackground(Tema.LATAR);
        JScrollPane gulir = new JScrollPane(isi, ScrollPaneConstants.VERTICAL_SCROLLBAR_AS_NEEDED,
                ScrollPaneConstants.HORIZONTAL_SCROLLBAR_NEVER);
        gulir.setBorder(null);
        gulir.getViewport().setBackground(Tema.LATAR);
        Tema.gulir(gulir.getVerticalScrollBar());
        add(gulir);
    }

    /** Mengambil data lalu menyusun isi halaman. Dipanggil setiap halaman dibuka. */
    protected abstract void muat();

    /** Menu yang ditandai di bilah atas, atau null. */
    protected Menu menu() { return null; }

    /** Dipanggil saat pengguna pindah. Jawaban server yang datang terlambat akan diabaikan. */
    void tutup() { tertutup = true; }

    boolean isTertutup() { return tertutup; }

    /** Mengambil data untuk halaman ini. Jika gagal, tampil pesan dan tombol coba lagi. */
    protected <T> void ambil(Tugas<T> tugas, Consumer<T> berhasil) {
        int ini = ++permintaan;
        memuat = true;
        // Isi lama dibiarkan tampil sampai yang baru datang, supaya halaman tidak berkedip.
        if (isi.getComponentCount() == 0) isi.add(Tema.redup("Memuat..."));
        segarkan();
        diLatar(tugas, hasil -> ganti(ini, () -> berhasil.accept(hasil)), gagal -> ganti(ini, () ->
                isi.add(Tema.kolom(16, Tema.paragraf(gagal.getMessage(), Tema.biasa(16), Tema.TEKS),
                        Tema.alir(0, new Tombol("Coba lagi", Tombol.Gaya.BIASA, this::muat))))));
    }

    private void ganti(int nomor, Runnable susun) {
        if (nomor != permintaan) return;
        memuat = false;
        Component fokus = KeyboardFocusManager.getCurrentKeyboardFocusManager().getFocusOwner();
        String nama = fokus != null && SwingUtilities.isDescendingFrom(fokus, isi) ? fokus.getName() : null;
        isi.removeAll();
        susun.run();
        segarkan();
        if (nama != null) kembalikanFokus(isi, nama);
    }

    /** Komponennya baru, tetapi pengguna papan ketik tetap berada di tempat yang sama. */
    private static boolean kembalikanFokus(Container dalam, String nama) {
        for (Component c : dalam.getComponents()) {
            if (nama.equals(c.getName()) && c.isFocusable()) return c.requestFocusInWindow();
            if (c instanceof Container && kembalikanFokus((Container) c, nama)) return true;
        }
        return false;
    }

    protected void keAtas() { isi.scrollRectToVisible(new Rectangle(0, 0, 1, 1)); }

    /** Menjalankan tindakan dari sebuah tombol. Tombolnya dimatikan sampai server menjawab supaya tidak terkirim dua kali. */
    protected <T> void jalankan(JButton tombol, Tugas<T> tugas, Consumer<T> berhasil) {
        jalankan(tombol, tugas, berhasil, () -> {});
    }

    protected <T> void jalankan(JButton tombol, Tugas<T> tugas, Consumer<T> berhasil, Runnable setelahGagal) {
        tombol.setEnabled(false);
        diLatar(tugas, hasil -> {
            berhasil.accept(hasil);
            // Jika halaman sedang dimuat ulang, tombol lama tetap mati sampai diganti yang baru.
            if (!memuat) tombol.setEnabled(true);
        }, gagal -> {
            tombol.setEnabled(true);
            app.beriTahu(gagal.getMessage(), false);
            setelahGagal.run();
        });
    }

    /** Untuk data pelengkap: jika gagal, halaman tetap bisa dipakai tanpa data itu. */
    protected <T> void ambilDiam(Tugas<T> tugas, Consumer<T> berhasil) { diLatar(tugas, berhasil, gagal -> {}); }

    private <T> void diLatar(Tugas<T> tugas, Consumer<T> berhasil, Consumer<ApiException> gagal) {
        app.mulaiSibuk();
        new SwingWorker<T, Void>() {
            private ApiException salah;

            @Override protected T doInBackground() {
                try {
                    return tugas.kerjakan();
                } catch (ApiException e) {
                    salah = e;
                } catch (RuntimeException e) {
                    salah = new ApiException(0, "Jawaban server tidak lengkap. Pastikan versi backend sudah yang terbaru.");
                }
                return null;
            }

            @Override protected void done() {
                try {
                    if (tertutup) return;
                    if (salah == null) berhasil.accept(ambilHasil());
                    else if (salah.isHarusMasuk()) app.sesiBerakhir();
                    else gagal.accept(salah);
                } finally {
                    app.selesaiSibuk();
                }
            }

            private T ambilHasil() {
                try {
                    return get();
                } catch (InterruptedException | java.util.concurrent.ExecutionException e) {
                    throw new IllegalStateException(e);
                }
            }
        }.execute();
    }

    protected void segarkan() {
        isi.revalidate();
        isi.repaint();
    }

    /** Isi halaman: selebar jendela, tetapi tidak lebih dari LEBAR_ISI supaya baris teks tetap nyaman dibaca. */
    private static final class Isi extends JPanel implements Scrollable {
        private static final long serialVersionUID = 1L;

        Isi() {
            super(new TataLetak.Kolom(28));
            setBackground(Tema.LATAR);
        }

        private void sesuaikan(int lebar) {
            int tepi = Math.max(32, (lebar - LEBAR_ISI) / 2);
            if (getBorder() == null || getInsets().left != tepi) setBorder(BorderFactory.createEmptyBorder(32, tepi, 56, tepi));
        }

        @Override public Dimension getPreferredSize() {
            if (getParent() instanceof JViewport && getParent().getWidth() > 0) {
                int lebar = getParent().getWidth();
                sesuaikan(lebar);
                if (getWidth() != lebar) setSize(lebar, getHeight());
            }
            return super.getPreferredSize();
        }

        @Override public Dimension getPreferredScrollableViewportSize() { return super.getPreferredSize(); }
        @Override public int getScrollableUnitIncrement(Rectangle r, int o, int d) { return 24; }
        @Override public int getScrollableBlockIncrement(Rectangle r, int o, int d) { return r.height - 48; }
        @Override public boolean getScrollableTracksViewportWidth() { return true; }
        @Override public boolean getScrollableTracksViewportHeight() { return false; }
    }
}
