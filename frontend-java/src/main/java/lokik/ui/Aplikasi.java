package lokik.ui;

import java.awt.BorderLayout;
import java.awt.Color;
import java.awt.Component;
import java.awt.Cursor;
import java.awt.Dimension;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.io.File;
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.util.function.Supplier;
import javax.swing.BorderFactory;
import javax.swing.JButton;
import javax.swing.JFileChooser;
import javax.swing.JPanel;
import javax.swing.JTextArea;
import javax.swing.Timer;
import lokik.model.Cetakable;
import lokik.model.Menu;
import lokik.model.Pelanggan;
import lokik.model.Pengguna;
import lokik.model.Format;
import lokik.net.LokikRepository;

/** Kerangka aplikasi: bilah atas, pemberitahuan, dan satu halaman yang sedang dibuka. */
public class Aplikasi extends JPanel {
    private static final long serialVersionUID = 1L;

    private final transient LokikRepository repo;
    private final JPanel bilah = new JPanel(new TataLetak.Jajar(6, true, 0, 1, 0));
    private final JPanel kabar = new JPanel(new TataLetak.Jajar(16, true, 1, 0));
    private final JPanel wadah = new JPanel(new BorderLayout());
    private final Timer tutupKabar = new Timer(8000, e -> setKabar(null, null));
    private transient Pengguna pengguna;
    private Halaman halaman;
    private transient Supplier<Halaman> setelahMasuk;
    private int sibuk;

    public Aplikasi(LokikRepository repo) {
        super(new BorderLayout());
        this.repo = repo;
        setPreferredSize(new Dimension(1240, 820));
        setBackground(Tema.LATAR);
        bilah.setBackground(Tema.LATAR);
        bilah.setBorder(BorderFactory.createCompoundBorder(BorderFactory.createMatteBorder(0, 0, 1, 0, Tema.PANEL_TERANG),
                BorderFactory.createEmptyBorder(12, 32, 12, 32)));
        kabar.setVisible(false);
        kabar.setBorder(BorderFactory.createEmptyBorder(8, 32, 8, 32));
        tutupKabar.setRepeats(false);
        wadah.setBackground(Tema.LATAR);
        add(Tema.kolom(0, bilah, kabar), BorderLayout.NORTH);
        add(wadah);
        buka(new HalamanMasuk(this));
    }

    LokikRepository getRepo() { return repo; }
    public Pengguna getPengguna() { return pengguna; }
    public Halaman getHalaman() { return halaman; }

    /** Gambar ikon jendela: huruf L di atas kotak jingga. */
    public static java.awt.Image ikon() {
        java.awt.image.BufferedImage b = new java.awt.image.BufferedImage(128, 128, java.awt.image.BufferedImage.TYPE_INT_ARGB);
        Graphics2D g = Tema.halus(b.createGraphics());
        g.setColor(Tema.AKSEN);
        g.fillRoundRect(8, 8, 112, 112, 32, 32);
        g.setColor(Tema.DI_AKSEN);
        g.setFont(Tema.judul(92));
        g.drawString("L", (128 - g.getFontMetrics().stringWidth("L")) / 2, 97);
        g.dispose();
        return b;
    }

    // ---------- pindah halaman ----------
    void buka(Halaman baru) {
        if (halaman != null) halaman.tutup();
        halaman = baru;
        wadah.removeAll();
        wadah.add(baru);
        gambarBilah();
        baru.muat();
        wadah.revalidate();
        wadah.repaint();
    }

    void buka(Menu m) { buka(halamanUntuk(m)); }

    private Halaman halamanUntuk(Menu m) {
        switch (m) {
            case FILM:          return new HalamanFilm(this);
            case PESANAN:       return new HalamanPesanan(this);
            case SALDO:         return new HalamanSaldo(this);
            case PERIKSA_TIKET: return new HalamanPetugas(this);
            case KELOLA_FILM:   return new HalamanKelolaFilm(this);
            case KELOLA_JADWAL: return new HalamanKelolaJadwal(this);
            case SEMUA_PESANAN: return new HalamanSemuaPesanan(this);
            case LAPORAN:       return new HalamanLaporan(this);
            default: throw new IllegalArgumentException("Menu belum punya halaman: " + m);
        }
    }

    // ---------- akun ----------
    void masukSebagai(Pengguna p) {
        pengguna = p;
        Supplier<Halaman> tujuan = setelahMasuk;
        setelahMasuk = null;
        beriTahu(p.sapaan(), true);
        if (tujuan != null && p instanceof Pelanggan) buka(tujuan.get());
        else buka(p.getMenu().get(0));
    }

    /** Tamu boleh melihat film. Saat memilih kursi ia diminta masuk dulu, lalu dibawa ke tujuan semula. */
    void perluMasuk(Supplier<Halaman> tujuan) {
        if (pengguna != null) {
            buka(tujuan.get());
            return;
        }
        setelahMasuk = tujuan;
        buka(new HalamanMasuk(this));
        beriTahu("Masuk atau daftar dulu untuk memilih kursi.", true);
    }

    void sesiBerakhir() {
        pengguna = null;
        repo.keluar();
        buka(new HalamanMasuk(this));
        beriTahu("Sesi berakhir. Silakan masuk lagi.", false);
    }

    private void keluar() {
        pengguna = null;
        setelahMasuk = null;
        new Thread(repo::keluar, "keluar").start();
        setKabar(null, null);
        buka(new HalamanMasuk(this));
    }

    void setSaldo(long saldo) {
        if (pengguna instanceof Pelanggan) ((Pelanggan) pengguna).setSaldo(saldo);
        gambarBilah();
    }

    // ---------- bilah atas ----------
    private void gambarBilah() {
        bilah.removeAll();
        Tombol logo = new Tombol("LOKIK.ID", Tombol.Gaya.TEKS, () -> buka(Menu.FILM));
        logo.setFont(Tema.judul(26));
        JPanel menu = Tema.alir(4), kanan = Tema.wadah(new TataLetak.Jajar(12, true));
        if (pengguna == null) {
            menu.add(tombolMenu(Menu.FILM));
            kanan.add(new Tombol("Masuk", Tombol.Gaya.PILIHAN, () -> buka(new HalamanMasuk(this))));
        } else {
            for (Menu m : pengguna.getMenu()) menu.add(tombolMenu(m));
            String info = pengguna instanceof Pelanggan
                    ? Format.rupiah(((Pelanggan) pengguna).getSaldo()) : pengguna.getPeran();
            kanan.add(Tema.label(info, Tema.tebal(15), Tema.TEKS));
            kanan.add(new Tombol("Keluar", Tombol.Gaya.PILIHAN, this::keluar));
        }
        menu.setBorder(BorderFactory.createEmptyBorder(0, 20, 0, 0));
        bilah.add(logo);
        bilah.add(menu);
        bilah.add(kanan);
        bilah.revalidate();
        bilah.repaint();
    }

    private JButton tombolMenu(Menu m) {
        boolean aktif = halaman != null && halaman.menu() == m;
        Tombol t = new Tombol(m.getLabel(), Tombol.Gaya.TEKS, () -> buka(m)) {
            private static final long serialVersionUID = 1L;
            @Override protected void paintComponent(Graphics g) {
                super.paintComponent(g);
                if (!aktif) return;
                Graphics2D g2 = Tema.halus(g);
                g2.setColor(Tema.AKSEN);
                g2.fillRoundRect(10, getHeight() - 4, getWidth() - 20, 3, 3, 3);
                g2.dispose();
            }
        };
        t.setBorder(BorderFactory.createEmptyBorder(9, 10, 9, 10));
        t.setForeground(aktif ? Tema.TEKS : Tema.REDUP);
        return t;
    }

    // ---------- pemberitahuan ----------
    void beriTahu(String pesan, boolean baik) {
        setKabar(pesan, baik ? Tema.BAIK : Tema.BURUK);
        // Pesan gagal tetap tampil sampai ditutup, supaya sempat dibaca.
        if (baik) tutupKabar.restart();
        else tutupKabar.stop();
    }

    private void setKabar(String pesan, Color warna) {
        kabar.removeAll();
        kabar.setVisible(pesan != null);
        if (pesan != null) {
            kabar.setBackground(warna);
            JTextArea t = Tema.paragraf(pesan, Tema.tebal(15), Tema.LATAR);
            t.setName("kabar");
            Tombol tutup = new Tombol("Tutup", Tombol.Gaya.PILIHAN, () -> setKabar(null, null));
            kabar.add(t);
            kabar.add(tutup);
        }
        revalidate();
        repaint();
    }

    /** Isi pemberitahuan yang sedang tampil, atau teks kosong. */
    public String getKabar() {
        for (Component c : kabar.getComponents()) if (c instanceof JTextArea) return ((JTextArea) c).getText();
        return "";
    }

    void mulaiSibuk() {
        if (sibuk++ == 0) setCursor(Cursor.getPredefinedCursor(Cursor.WAIT_CURSOR));
    }

    void selesaiSibuk() {
        if (--sibuk == 0) setCursor(Cursor.getDefaultCursor());
    }

    public boolean isSibuk() { return sibuk > 0; }

    // ---------- cetak ----------
    /** Menerima objek apa pun yang Cetakable: tiket maupun laporan. */
    void simpan(Cetakable dokumen) {
        JFileChooser pilih = new JFileChooser();
        pilih.setDialogTitle("Simpan");
        pilih.setSelectedFile(new File(dokumen.namaBerkas() + ".txt"));
        if (pilih.showSaveDialog(this) != JFileChooser.APPROVE_OPTION) return;
        File tujuan = pilih.getSelectedFile();
        if (tujuan.exists()) {
            beriTahu("Berkas " + tujuan.getName() + " sudah ada. Pilih nama lain.", false);
            return;
        }
        try {
            Files.write(tujuan.toPath(), dokumen.cetak().getBytes(StandardCharsets.UTF_8));
            beriTahu("Tersimpan di " + tujuan.getPath(), true);
        } catch (IOException e) {
            beriTahu("Berkas tidak bisa disimpan di folder itu. Pilih folder lain.", false);
        }
    }
}
