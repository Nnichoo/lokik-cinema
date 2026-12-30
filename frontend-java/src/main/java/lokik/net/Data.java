package lokik.net;

import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;
import java.util.Map;
import java.util.function.Function;

/** Pembungkus satu objek JSON, supaya isinya bisa diambil dengan tipe yang benar. */
final class Data {
    private final Map<?, ?> isi;

    Data(Object o) {
        if (!(o instanceof Map)) throw new IllegalArgumentException("Seharusnya objek JSON");
        this.isi = (Map<?, ?>) o;
    }

    boolean ada(String k) { return isi.get(k) != null; }
    String teks(String k) { return ada(k) ? isi.get(k).toString() : ""; }
    String teksAtauNull(String k) { return ada(k) ? isi.get(k).toString() : null; }
    long uang(String k) { return ada(k) ? ((Number) isi.get(k)).longValue() : 0; }
    int angka(String k) { return (int) uang(k); }
    double pecahan(String k) { return ada(k) ? ((Number) isi.get(k)).doubleValue() : 0; }
    boolean benar(String k) { return Boolean.TRUE.equals(isi.get(k)); }
    LocalDateTime waktu(String k) { return ada(k) ? LocalDateTime.parse(teks(k)) : null; }
    LocalDate tanggal(String k) { return LocalDate.parse(teks(k)); }
    Data objek(String k) { return new Data(isi.get(k)); }

    <T> List<T> daftar(String k, Function<Data, T> ubah) { return daftar(isi.get(k), ubah); }

    List<String> daftarTeks(String k) {
        List<String> hasil = new ArrayList<>();
        if (ada(k)) for (Object o : (List<?>) isi.get(k)) hasil.add(o.toString());
        return hasil;
    }

    static <T> List<T> daftar(Object larik, Function<Data, T> ubah) {
        List<T> hasil = new ArrayList<>();
        if (larik != null) for (Object o : (List<?>) larik) hasil.add(ubah.apply(new Data(o)));
        return hasil;
    }
}
