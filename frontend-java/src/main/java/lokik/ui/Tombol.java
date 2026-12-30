package lokik.ui;

import java.awt.BasicStroke;
import java.awt.Color;
import java.awt.Cursor;
import java.awt.Graphics;
import java.awt.Graphics2D;
import javax.swing.BorderFactory;
import javax.swing.JButton;
import javax.swing.Timer;
import javax.swing.plaf.basic.BasicButtonUI;

/** Tombol bergaya Lokik.Id. */
class Tombol extends JButton {
    private static final long serialVersionUID = 1L;

    enum Gaya { UTAMA, BIASA, BAHAYA, TEKS, TAUTAN, PILIHAN }

    private final Gaya gaya;
    private boolean terpilih;

    Tombol(String teks, Gaya gaya, Runnable aksi) {
        super(teks);
        this.gaya = gaya;
        setUI(new BasicButtonUI());
        setName(teks);
        boolean polos = gaya == Gaya.TEKS || gaya == Gaya.TAUTAN;
        setFont(polos ? Tema.biasa(15) : Tema.tebal(15));
        setContentAreaFilled(false);
        setFocusPainted(false);
        setOpaque(false);
        setRolloverEnabled(true);
        int kiri = polos ? 0 : gaya == Gaya.PILIHAN ? 14 : 20, atas = polos || gaya == Gaya.PILIHAN ? 9 : 13;
        setBorder(BorderFactory.createEmptyBorder(atas, kiri, atas, polos ? 4 : kiri));
        setCursor(Cursor.getPredefinedCursor(Cursor.HAND_CURSOR));
        addActionListener(e -> aksi.run());
        warnai();
    }

    /** Untuk gaya PILIHAN: menandai pilihan yang sedang berlaku. */
    Tombol setTerpilih(boolean ya) {
        terpilih = ya;
        getAccessibleContext().setAccessibleDescription(ya ? "terpilih" : null);
        warnai();
        return this;
    }

    boolean isTerpilih() { return terpilih; }

    private void warnai() {
        setForeground(gaya == Gaya.UTAMA || terpilih ? Tema.DI_AKSEN : gaya == Gaya.BAHAYA ? Tema.BURUK : Tema.TEKS);
        repaint();
    }

    @Override protected void paintComponent(Graphics g) {
        Graphics2D g2 = Tema.halus(g);
        if (!isEnabled()) g2.setComposite(java.awt.AlphaComposite.SrcOver.derive(.45f));
        boolean sorot = isEnabled() && getModel().isRollover();
        int w = getWidth(), h = getHeight();
        if (gaya == Gaya.BAHAYA) {
            g2.setColor(sorot ? new Color(0x3a2a2f) : Tema.LATAR);
            g2.fillRoundRect(1, 1, w - 3, h - 3, 12, 12);
            g2.setColor(Tema.BURUK);
            g2.drawRoundRect(1, 1, w - 3, h - 3, 12, 12);
        } else if (gaya == Gaya.TAUTAN) {
            g2.setColor(sorot ? Tema.AKSEN_TERANG : Tema.AKSEN);
            g2.fillRect(0, h - 8, w - 4, 2);
        } else if (gaya != Gaya.TEKS) {
            boolean aksen = gaya == Gaya.UTAMA || terpilih;
            g2.setColor(aksen ? (sorot ? Tema.AKSEN_TERANG : Tema.AKSEN) : sorot ? Tema.GARIS : Tema.PANEL_TERANG);
            g2.fillRoundRect(0, 0, w, h, 12, 12);
        }
        if (isFocusOwner()) {
            g2.setColor(Tema.PERHATIAN);
            g2.setStroke(new BasicStroke(2f));
            g2.drawRoundRect(1, 1, w - 3, h - 3, 11, 11);
        }
        super.paintComponent(g2);
        g2.dispose();
    }

    /** Tombol untuk tindakan yang tidak bisa diurungkan: baru berjalan setelah ditekan dua kali. */
    static Tombol denganKonfirmasi(String teks, String konfirmasi, Runnable aksi) {
        Tombol[] t = new Tombol[1];
        Timer ulang = new Timer(5000, e -> t[0].setText(teks));
        ulang.setRepeats(false);
        t[0] = new Tombol(teks, Gaya.BAHAYA, () -> {
            if (t[0].getText().equals(konfirmasi)) {
                ulang.stop();
                t[0].setText(teks);
                aksi.run();
            } else {
                t[0].setText(konfirmasi);
                ulang.restart();
            }
        });
        return t[0];
    }
}
