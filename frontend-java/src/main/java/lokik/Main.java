package lokik;

import java.awt.Dimension;
import java.io.IOException;
import java.io.InputStream;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.Properties;
import javax.swing.JFrame;
import javax.swing.SwingUtilities;
import lokik.net.ApiClient;
import lokik.net.LokikRepository;
import lokik.ui.Aplikasi;

/** Titik awal aplikasi desktop Lokik.Id. */
public final class Main {
    private static final String ALAMAT_BAWAAN = "http://lokik-web-laravel.test/api";

    private Main() {}

    public static void main(String[] args) {
        // Huruf halus di Windows dan nama aplikasi di macOS. Harus diatur sebelum jendela dibuat.
        System.setProperty("awt.useSystemAAFontSettings", "on");
        System.setProperty("swing.aatext", "true");
        System.setProperty("apple.awt.application.name", "Lokik.Id");
        System.setProperty("apple.awt.application.appearance", "NSAppearanceNameDarkAqua");

        LokikRepository repo = new LokikRepository(new ApiClient(alamatApi()));
        SwingUtilities.invokeLater(() -> {
            JFrame jendela = new JFrame("Lokik.Id");
            jendela.setDefaultCloseOperation(JFrame.EXIT_ON_CLOSE);
            jendela.setIconImage(Aplikasi.ikon());
            jendela.setContentPane(new Aplikasi(repo));
            jendela.setMinimumSize(new Dimension(960, 640));
            jendela.setSize(1240, 820);
            jendela.setLocationRelativeTo(null);
            jendela.setVisible(true);
        });
    }

    /** Urutan: -Dlokik.api=..., lalu berkas lokik.properties di folder aplikasi, lalu alamat bawaan. */
    static String alamatApi() {
        String alamat = System.getProperty("lokik.api");
        Path berkas = Path.of("lokik.properties");
        if (alamat == null && Files.isReadable(berkas)) {
            Properties p = new Properties();
            try (InputStream in = Files.newInputStream(berkas)) {
                p.load(in);
                alamat = p.getProperty("api");
            } catch (IOException e) {
                System.err.println("lokik.properties tidak terbaca, memakai alamat bawaan.");
            }
        }
        return alamat == null || alamat.isBlank() ? ALAMAT_BAWAAN : alamat.trim();
    }
}
