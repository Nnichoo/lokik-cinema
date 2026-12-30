package lokik.ui;

import java.awt.Color;
import java.awt.Dimension;
import java.awt.Graphics;
import java.awt.Graphics2D;
import java.awt.RenderingHints;
import java.awt.geom.AffineTransform;
import java.awt.geom.RoundRectangle2D;
import java.awt.image.BufferedImage;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.time.Duration;
import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import javax.imageio.ImageIO;
import javax.swing.JPanel;
import javax.swing.SwingUtilities;
import lokik.model.Film;

/** Gambar poster film berbanding 2:3. Diunduh di latar belakang, dan diganti kartu judul jika tidak ada. */
class Poster extends JPanel {
    private static final long serialVersionUID = 1L;
    private static final Map<String, BufferedImage> SIMPANAN = new ConcurrentHashMap<>();
    private static final HttpClient HTTP = HttpClient.newBuilder().connectTimeout(Duration.ofSeconds(8))
            .followRedirects(HttpClient.Redirect.NORMAL).build();
    private static final ExecutorService UNDUH = Executors.newFixedThreadPool(4, r -> {
        Thread t = new Thread(r, "poster");
        t.setDaemon(true);
        return t;
    });

    private final transient Film film;
    private final int lebarTetap;
    private transient BufferedImage ukuranPas;

    /** lebarTetap 0 berarti mengikuti lebar kolomnya. */
    Poster(Film film, int lebarTetap) {
        this.film = film;
        this.lebarTetap = lebarTetap;
        setOpaque(false);
        getAccessibleContext().setAccessibleName("Poster " + film.getJudul());
        String alamat = film.getPoster();
        if (alamat != null && alamat.matches("https?://.*") && !SIMPANAN.containsKey(alamat)) UNDUH.execute(() -> unduh(alamat));
    }

    private void unduh(String alamat) {
        try {
            if (!SIMPANAN.containsKey(alamat)) {
                HttpRequest r = HttpRequest.newBuilder(URI.create(alamat)).timeout(Duration.ofSeconds(20)).build();
                BufferedImage g = ImageIO.read(HTTP.send(r, HttpResponse.BodyHandlers.ofInputStream()).body());
                if (g != null) SIMPANAN.put(alamat, g);
            }
        } catch (InterruptedException e) {
            Thread.currentThread().interrupt();
        } catch (Exception e) {
            // Tanpa gambar, kartu judul tetap tampil.
        }
        SwingUtilities.invokeLater(this::repaint);
    }

    /** True jika gambarnya sudah ada, atau film ini memang tanpa gambar. */
    boolean isSiap() { return film.getPoster() == null || SIMPANAN.containsKey(film.getPoster()); }

    @Override public Dimension getPreferredSize() {
        int l = lebarTetap > 0 ? lebarTetap : Math.max(getWidth(), 1);
        return new Dimension(l, l * 3 / 2);
    }

    @Override protected void paintComponent(Graphics g) {
        Graphics2D g2 = Tema.halus(g);
        int w = getWidth(), h = getHeight();
        BufferedImage gambar = film.getPoster() == null ? null : SIMPANAN.get(film.getPoster());
        g2.clip(new RoundRectangle2D.Float(0, 0, w, h, 14, 14));
        g2.setColor(warna(film));
        g2.fillRect(0, 0, w, h);
        if (gambar == null) {
            if (w >= 90) tulisJudul(g2, w, h);
        } else {
            double skala = g2.getTransform().getScaleX();
            int pw = (int) Math.ceil(w * skala), ph = (int) Math.ceil(h * skala);
            if (ukuranPas == null || ukuranPas.getWidth() != pw || ukuranPas.getHeight() != ph) ukuranPas = potong(gambar, pw, ph);
            AffineTransform t = AffineTransform.getScaleInstance((double) w / pw, (double) h / ph);
            g2.drawImage(ukuranPas, t, null);
        }
        g2.dispose();
    }

    private void tulisJudul(Graphics2D g2, int w, int h) {
        javax.swing.JTextArea a = Tema.paragraf(film.getJudul(), Tema.judul(w / 7f), Tema.TEKS);
        a.setSize(w - 24, h - 24);
        g2.translate(12, 14);
        a.paint(g2);
        g2.translate(-12, -14);
    }

    /** Mengecilkan bertahap supaya hasilnya tajam, dan memotong sisi yang lebih agar memenuhi bingkai. */
    private static BufferedImage potong(BufferedImage a, int w, int h) {
        double s = Math.max((double) w / a.getWidth(), (double) h / a.getHeight());
        BufferedImage b = a;
        while (s < .5) {
            b = skala(b, b.getWidth() / 2, b.getHeight() / 2, 0, 0, b.getWidth() / 2, b.getHeight() / 2);
            s *= 2;
        }
        int lw = (int) Math.round(b.getWidth() * s), lh = (int) Math.round(b.getHeight() * s);
        return skala(b, w, h, (w - lw) / 2, (h - lh) / 2, lw, lh);
    }

    private static BufferedImage skala(BufferedImage a, int w, int h, int x, int y, int lw, int lh) {
        BufferedImage b = new BufferedImage(Math.max(1, w), Math.max(1, h), BufferedImage.TYPE_INT_RGB);
        Graphics2D g = b.createGraphics();
        g.setRenderingHint(RenderingHints.KEY_INTERPOLATION, RenderingHints.VALUE_INTERPOLATION_BICUBIC);
        g.drawImage(a, x, y, lw, lh, null);
        g.dispose();
        return b;
    }

    static Color warna(Film f) {
        try {
            return Color.decode(f.getWarna());
        } catch (NumberFormatException e) {
            return Tema.PANEL_TERANG;
        }
    }
}
