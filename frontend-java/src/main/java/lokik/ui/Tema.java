package lokik.ui;

import java.awt.BasicStroke;
import java.awt.Color;
import java.awt.Component;
import java.awt.Dimension;
import java.awt.Font;
import java.awt.FontFormatException;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.awt.Insets;
import java.awt.RenderingHints;
import java.io.IOException;
import java.io.InputStream;
import javax.swing.BorderFactory;
import javax.swing.DefaultListCellRenderer;
import javax.swing.JButton;
import javax.swing.JCheckBox;
import javax.swing.JComboBox;
import javax.swing.JComponent;
import javax.swing.JLabel;
import javax.swing.JList;
import javax.swing.JPanel;
import javax.swing.JScrollBar;
import javax.swing.JScrollPane;
import javax.swing.JTextArea;
import javax.swing.border.AbstractBorder;
import javax.swing.plaf.basic.BasicComboBoxUI;
import javax.swing.plaf.basic.BasicScrollBarUI;
import javax.swing.text.JTextComponent;

/** Warna, huruf, dan komponen kecil yang dipakai semua halaman. Warnanya sama dengan situs Lokik.Id. */
final class Tema {
    static final Color LATAR = new Color(0x0a1e25), PANEL = new Color(0x102b34), PANEL_TERANG = new Color(0x193c47);
    static final Color GARIS = new Color(0x2a515c), TEKS = new Color(0xeff5f0), REDUP = new Color(0xa6bfc3);
    static final Color AKSEN = new Color(0xff6847), AKSEN_TERANG = new Color(0xff8062), DI_AKSEN = new Color(0x1f0903);
    static final Color KERTAS = new Color(0xffd6c5), TINTA = new Color(0x2a1210), TINTA_REDUP = new Color(0x7a463b);
    static final Color BAIK = new Color(0x86e3b4), PERHATIAN = new Color(0xffce73), BURUK = new Color(0xffa59b);

    private static final Font BIASA = huruf("Biasa"), TEBAL = huruf("Tebal"), JUDUL = huruf("Judul");

    private Tema() {}

    private static Font huruf(String nama) {
        try (InputStream in = Tema.class.getResourceAsStream("/lokik/font/" + nama + ".ttf")) {
            if (in != null) return Font.createFont(Font.TRUETYPE_FONT, in);
        } catch (IOException | FontFormatException e) {
            // Lanjut memakai huruf bawaan komputer.
        }
        return new Font(Font.SANS_SERIF, "Biasa".equals(nama) ? Font.PLAIN : Font.BOLD, 1);
    }

    static Font biasa(float ukuran) { return BIASA.deriveFont(ukuran); }
    static Font tebal(float ukuran) { return TEBAL.deriveFont(ukuran); }
    static Font judul(float ukuran) { return JUDUL.deriveFont(ukuran); }

    static Graphics2D halus(Graphics g) {
        Graphics2D g2 = (Graphics2D) g.create();
        g2.setRenderingHint(RenderingHints.KEY_ANTIALIASING, RenderingHints.VALUE_ANTIALIAS_ON);
        g2.setRenderingHint(RenderingHints.KEY_TEXT_ANTIALIASING, RenderingHints.VALUE_TEXT_ANTIALIAS_ON);
        g2.setRenderingHint(RenderingHints.KEY_STROKE_CONTROL, RenderingHints.VALUE_STROKE_PURE);
        return g2;
    }

    // ---------- wadah ----------
    static JPanel wadah(TataLetak tata, Component... isi) {
        JPanel p = new JPanel(tata);
        p.setOpaque(false);
        for (Component c : isi) p.add(c);
        return p;
    }

    static JPanel kolom(int jarak, Component... isi) { return wadah(new TataLetak.Kolom(jarak), isi); }
    static JPanel alir(int jarak, Component... isi) { return wadah(new TataLetak.Alir(jarak), isi); }

    /** Wadah dengan latar dan sudut melengkung. */
    static JPanel kartu(Color warna, int tepi, TataLetak tata, Component... isi) {
        JPanel p = new JPanel(tata) {
            private static final long serialVersionUID = 1L;
            @Override protected void paintComponent(Graphics g) {
                Graphics2D g2 = halus(g);
                g2.setColor(warna);
                g2.fillRoundRect(0, 0, getWidth(), getHeight(), 20, 20);
                g2.dispose();
            }
        };
        p.setOpaque(false);
        p.setBorder(BorderFactory.createEmptyBorder(tepi, tepi, tepi, tepi));
        for (Component c : isi) p.add(c);
        return p;
    }

    // ---------- teks ----------
    static JLabel label(String teks, Font f, Color warna) {
        JLabel l = new JLabel(teks);
        // Teks dari server tidak boleh ditafsirkan sebagai HTML.
        l.putClientProperty("html.disable", Boolean.TRUE);
        l.setText(teks);
        l.setFont(f);
        l.setForeground(warna);
        return l;
    }

    static JLabel teks(String t) { return label(t, biasa(15), TEKS); }
    static JLabel redup(String t) { return label(t, biasa(14), REDUP); }
    static JLabel subjudul(String t) { return label(t, tebal(19), TEKS); }

    /** Teks panjang yang turun baris sendiri. */
    static JTextArea paragraf(String teks, Font f, Color warna) {
        JTextArea a = new JTextArea(teks);
        a.setLineWrap(true);
        a.setWrapStyleWord(true);
        a.setEditable(false);
        a.setFocusable(false);
        a.setOpaque(false);
        a.setBorder(null);
        a.setFont(f);
        a.setForeground(warna);
        return a;
    }

    static JTextArea judulBesar(String t) { return paragraf(t, judul(40), TEKS); }

    // ---------- isian ----------
    static <T extends JTextComponent> T isian(T k, String nama) {
        k.setName(nama);
        k.setFont(biasa(15));
        k.setForeground(TEKS);
        k.setBackground(PANEL);
        k.setCaretColor(TEKS);
        k.setSelectionColor(AKSEN);
        k.setSelectedTextColor(DI_AKSEN);
        k.setBorder(BorderFactory.createCompoundBorder(new Garis(), BorderFactory.createEmptyBorder(11, 14, 11, 14)));
        return k;
    }

    /** Judul kecil di atas kotak isian. */
    static JPanel berlabel(String label, JComponent isian) {
        JLabel l = label(label, tebal(14), TEKS);
        l.setLabelFor(isian instanceof JScrollPane ? ((JScrollPane) isian).getViewport().getView() : isian);
        return kolom(6, l, isian);
    }

    static <T> JComboBox<T> pilihan(JComboBox<T> k, String nama) {
        k.setName(nama);
        k.getAccessibleContext().setAccessibleName(nama);
        k.setUI(new BasicComboBoxUI() {
            @Override protected JButton createArrowButton() {
                JButton b = new JButton() {
                    private static final long serialVersionUID = 1L;
                    @Override public void paint(Graphics g) {
                        Graphics2D g2 = halus(g);
                        g2.setColor(PANEL);
                        g2.fillRect(0, 0, getWidth(), getHeight());
                        g2.setColor(REDUP);
                        g2.setStroke(new BasicStroke(1.8f));
                        int x = getWidth() / 2, y = getHeight() / 2;
                        g2.drawPolyline(new int[] {x - 5, x, x + 5}, new int[] {y - 2, y + 3, y - 2}, 3);
                        g2.dispose();
                    }
                };
                b.setBorder(null);
                return b;
            }
            @Override public void paintCurrentValueBackground(Graphics g, java.awt.Rectangle r, boolean fokus) {
                g.setColor(PANEL);
                g.fillRect(r.x, r.y, r.width, r.height);
            }
        });
        k.setRenderer(new DefaultListCellRenderer() {
            private static final long serialVersionUID = 1L;
            @Override public Component getListCellRendererComponent(JList<?> l, Object v, int i, boolean pilih, boolean f) {
                super.getListCellRendererComponent(l, v, i, pilih, false);
                l.setBackground(PANEL_TERANG);
                setBackground(i < 0 ? PANEL : pilih ? GARIS : PANEL_TERANG);
                setForeground(TEKS);
                setFont(biasa(15));
                setBorder(BorderFactory.createEmptyBorder(i < 0 ? 4 : 8, 12, i < 0 ? 4 : 8, 12));
                return this;
            }
        });
        k.setBackground(PANEL);
        k.setForeground(TEKS);
        k.setFont(biasa(15));
        k.setMaximumRowCount(12);
        k.setBorder(BorderFactory.createCompoundBorder(new Garis(), BorderFactory.createEmptyBorder(7, 2, 7, 6)));
        return k;
    }

    static JCheckBox centang(String teks, String nama, Color warna) {
        JCheckBox c = new JCheckBox(teks);
        c.setName(nama);
        c.setOpaque(false);
        c.setFont(biasa(14));
        c.setForeground(warna);
        c.setBorder(null);
        c.setIconTextGap(10);
        c.setFocusPainted(false);
        c.setIcon(new KotakCentang());
        return c;
    }

    private static final class KotakCentang implements javax.swing.Icon {
        @Override public int getIconWidth() { return 20; }
        @Override public int getIconHeight() { return 20; }
        @Override public void paintIcon(Component c, Graphics g, int x, int y) {
            JCheckBox k = (JCheckBox) c;
            Graphics2D g2 = halus(g);
            g2.translate(x, y);
            g2.setColor(k.isSelected() ? AKSEN : LATAR);
            g2.fillRoundRect(1, 1, 18, 18, 6, 6);
            g2.setColor(k.isFocusOwner() ? PERHATIAN : k.isSelected() ? AKSEN : REDUP);
            g2.setStroke(new BasicStroke(1.5f));
            g2.drawRoundRect(1, 1, 18, 18, 6, 6);
            if (k.isSelected()) {
                g2.setColor(DI_AKSEN);
                g2.setStroke(new BasicStroke(2.2f, BasicStroke.CAP_ROUND, BasicStroke.JOIN_ROUND));
                g2.drawPolyline(new int[] {6, 9, 15}, new int[] {10, 14, 6}, 3);
            }
            g2.dispose();
        }
    }

    /** Garis tepi kotak isian. Berubah kuning saat kotaknya sedang diisi. */
    private static final class Garis extends AbstractBorder {
        private static final long serialVersionUID = 1L;
        @Override public Insets getBorderInsets(Component c, Insets i) {
            i.set(2, 2, 2, 2);
            return i;
        }
        @Override public void paintBorder(Component c, Graphics g, int x, int y, int w, int h) {
            Graphics2D g2 = halus(g);
            g2.setColor(c.isFocusOwner() ? PERHATIAN : GARIS);
            g2.setStroke(new BasicStroke(c.isFocusOwner() ? 2f : 1.2f));
            g2.drawRoundRect(x + 1, y + 1, w - 3, h - 3, 8, 8);
            g2.dispose();
            // Garisnya berubah saat fokus berpindah, jadi komponennya perlu digambar ulang.
            JComponent k = (JComponent) c;
            if (k.getClientProperty("garis") == null) {
                k.putClientProperty("garis", Boolean.TRUE);
                k.addFocusListener(new java.awt.event.FocusAdapter() {
                    @Override public void focusGained(java.awt.event.FocusEvent e) { k.repaint(); }
                    @Override public void focusLost(java.awt.event.FocusEvent e) { k.repaint(); }
                });
            }
        }
    }

    static void gulir(JScrollBar b) {
        b.setUnitIncrement(24);
        b.setPreferredSize(new Dimension(12, 12));
        b.setUI(new BasicScrollBarUI() {
            private JButton kosong() {
                JButton t = new JButton();
                t.setPreferredSize(new Dimension(0, 0));
                return t;
            }
            @Override protected JButton createDecreaseButton(int o) { return kosong(); }
            @Override protected JButton createIncreaseButton(int o) { return kosong(); }
            @Override protected void paintTrack(Graphics g, JComponent c, java.awt.Rectangle r) {
                g.setColor(LATAR);
                g.fillRect(r.x, r.y, r.width, r.height);
            }
            @Override protected void paintThumb(Graphics g, JComponent c, java.awt.Rectangle r) {
                Graphics2D g2 = halus(g);
                g2.setColor(GARIS);
                g2.fillRoundRect(r.x + 3, r.y + 2, r.width - 6, r.height - 4, 6, 6);
                g2.dispose();
            }
        });
    }
}
