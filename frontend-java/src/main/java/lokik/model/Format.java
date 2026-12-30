package lokik.model;

import java.time.LocalDate;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.Locale;

/** Cara menulis uang, tanggal, dan jam. Dipakai semua halaman supaya tulisannya seragam. */
public final class Format {
    private static final Locale ID = new Locale("id", "ID");
    private static final DateTimeFormatter TANGGAL = DateTimeFormatter.ofPattern("d MMM yyyy", ID);
    private static final DateTimeFormatter HARI = DateTimeFormatter.ofPattern("EEEE, d MMM yyyy", ID);
    private static final DateTimeFormatter JAM = DateTimeFormatter.ofPattern("HH.mm", ID);

    private Format() {}

    public static String rupiah(long n) {
        return (n < 0 ? "-" : "") + "Rp" + String.format(ID, "%,d", Math.abs(n));
    }

    public static String tanggal(LocalDate t) { return TANGGAL.format(t); }
    public static String hariTanggal(LocalDateTime t) { return HARI.format(t); }
    public static String jam(LocalDateTime t) { return JAM.format(t); }
    public static String persen(double p) { return String.format(ID, "%.1f%%", p); }

    public static String hari(LocalDate t) {
        LocalDate kini = LocalDate.now();
        if (t.equals(kini)) return "Hari ini";
        if (t.equals(kini.plusDays(1))) return "Besok";
        return DateTimeFormatter.ofPattern("EEE, d MMM", ID).format(t);
    }

    /** 605 detik menjadi "10:05". */
    public static String hitungMundur(long detik) {
        return String.format("%02d:%02d", detik / 60, detik % 60);
    }
}
