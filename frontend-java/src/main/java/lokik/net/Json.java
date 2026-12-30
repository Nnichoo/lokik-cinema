package lokik.net;

import java.util.ArrayList;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;

/** Pembaca dan penulis JSON sederhana, supaya aplikasi tidak butuh library tambahan. */
public final class Json {
    private final String s;
    private int i;

    private Json(String s) { this.s = s; }

    /** Objek menjadi Map, larik menjadi List, angka menjadi Double. */
    public static Object baca(String teks) {
        Json j = new Json(teks);
        try {
            Object hasil = j.nilai();
            j.spasi();
            if (j.i != teks.length()) throw new IllegalArgumentException("Ada sisa teks di posisi " + j.i);
            return hasil;
        } catch (IndexOutOfBoundsException e) {
            throw new IllegalArgumentException("JSON terpotong");
        }
    }

    private void spasi() {
        while (i < s.length() && Character.isWhitespace(s.charAt(i))) i++;
    }

    private void harap(char c) {
        spasi();
        if (s.charAt(i) != c) throw new IllegalArgumentException("Seharusnya '" + c + "' di posisi " + i);
        i++;
    }

    private Object nilai() {
        spasi();
        char c = s.charAt(i);
        if (c == '{') return objek();
        if (c == '[') return larik();
        if (c == '"') return teks();
        if (s.startsWith("true", i))  { i += 4; return Boolean.TRUE; }
        if (s.startsWith("false", i)) { i += 5; return Boolean.FALSE; }
        if (s.startsWith("null", i))  { i += 4; return null; }
        int awal = i;
        while (i < s.length() && "+-0123456789.eE".indexOf(s.charAt(i)) >= 0) i++;
        return Double.valueOf(s.substring(awal, i));
    }

    private Map<String, Object> objek() {
        Map<String, Object> m = new LinkedHashMap<>();
        harap('{');
        spasi();
        if (s.charAt(i) == '}') { i++; return m; }
        while (true) {
            spasi();
            String kunci = teks();
            harap(':');
            m.put(kunci, nilai());
            spasi();
            if (s.charAt(i) == '}') { i++; return m; }
            harap(',');
        }
    }

    private List<Object> larik() {
        List<Object> l = new ArrayList<>();
        harap('[');
        spasi();
        if (s.charAt(i) == ']') { i++; return l; }
        while (true) {
            l.add(nilai());
            spasi();
            if (s.charAt(i) == ']') { i++; return l; }
            harap(',');
        }
    }

    private String teks() {
        harap('"');
        StringBuilder sb = new StringBuilder();
        while (true) {
            char c = s.charAt(i++);
            if (c == '"') return sb.toString();
            if (c != '\\') { sb.append(c); continue; }
            char e = s.charAt(i++);
            switch (e) {
                case 'n': sb.append('\n'); break;
                case 't': sb.append('\t'); break;
                case 'r': sb.append('\r'); break;
                case 'b': sb.append('\b'); break;
                case 'f': sb.append('\f'); break;
                case 'u': sb.append((char) Integer.parseInt(s.substring(i, i + 4), 16)); i += 4; break;
                default:  sb.append(e);
            }
        }
    }

    public static String tulis(Object o) {
        StringBuilder sb = new StringBuilder();
        tulis(o, sb);
        return sb.toString();
    }

    private static void tulis(Object o, StringBuilder sb) {
        String pemisah = "";
        if (o instanceof Map) {
            sb.append('{');
            for (Map.Entry<?, ?> e : ((Map<?, ?>) o).entrySet()) {
                sb.append(pemisah);
                kutip(e.getKey().toString(), sb);
                sb.append(':');
                tulis(e.getValue(), sb);
                pemisah = ",";
            }
            sb.append('}');
        } else if (o instanceof List) {
            sb.append('[');
            for (Object x : (List<?>) o) {
                sb.append(pemisah);
                tulis(x, sb);
                pemisah = ",";
            }
            sb.append(']');
        } else if (o == null || o instanceof Number || o instanceof Boolean) {
            sb.append(o);
        } else {
            kutip(o.toString(), sb);
        }
    }

    private static void kutip(String t, StringBuilder sb) {
        sb.append('"');
        for (char c : t.toCharArray()) {
            if (c == '"' || c == '\\') sb.append('\\').append(c);
            else if (c < ' ') sb.append(String.format("\\u%04x", (int) c));
            else sb.append(c);
        }
        sb.append('"');
    }
}
