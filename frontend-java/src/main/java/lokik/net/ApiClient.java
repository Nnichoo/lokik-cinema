package lokik.net;

import java.io.IOException;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.nio.charset.StandardCharsets;
import java.time.Duration;
import java.util.List;
import java.util.Map;

/** Mengirim permintaan ke backend Laravel dan mengembalikan jawabannya sebagai objek Java. */
public class ApiClient {
    private final String alamat;
    private final HttpClient http = HttpClient.newBuilder().connectTimeout(Duration.ofSeconds(8)).build();
    private volatile String token;

    public ApiClient(String alamat) {
        this.alamat = alamat.replaceAll("/+$", "");
    }

    /** Token didapat saat masuk dan ikut dikirim pada setiap permintaan. Null berarti belum masuk. */
    public void setToken(String token) { this.token = token; }
    public boolean isMasuk() { return token != null; }
    public String getAlamat() { return alamat; }

    public Object get(String path) throws ApiException { return kirim("GET", path, null); }
    public Object post(String path, Map<String, Object> isi) throws ApiException { return kirim("POST", path, isi); }
    public Object put(String path, Map<String, Object> isi) throws ApiException { return kirim("PUT", path, isi); }
    public Object patch(String path, Map<String, Object> isi) throws ApiException { return kirim("PATCH", path, isi); }

    private Object kirim(String metode, String path, Map<String, Object> isi) throws ApiException {
        HttpRequest.Builder b = HttpRequest.newBuilder(URI.create(alamat + path))
                .timeout(Duration.ofSeconds(20))
                .header("Accept", "application/json")
                .header("Content-Type", "application/json; charset=utf-8")
                .method(metode, isi == null
                        ? HttpRequest.BodyPublishers.noBody()
                        : HttpRequest.BodyPublishers.ofString(Json.tulis(isi), StandardCharsets.UTF_8));
        if (token != null) b.header("Authorization", "Bearer " + token);
        HttpResponse<String> r;
        try {
            r = http.send(b.build(), HttpResponse.BodyHandlers.ofString(StandardCharsets.UTF_8));
        } catch (IOException e) {
            throw new ApiException(0, "Server tidak terjangkau. Pastikan Laravel dan MySQL sudah berjalan, lalu coba lagi.");
        } catch (InterruptedException e) {
            Thread.currentThread().interrupt();
            throw new ApiException(0, "Permintaan dihentikan.");
        }
        Object data;
        try {
            data = Json.baca(r.body());
        } catch (IllegalArgumentException e) {
            throw new ApiException(r.statusCode(), "Jawaban server tidak dikenali. Periksa alamat API: " + alamat);
        }
        if (r.statusCode() >= 400) throw new ApiException(r.statusCode(), pesanGagal(r.statusCode(), data));
        return data;
    }

    /** Pesan aturan dari server diteruskan apa adanya. Kesalahan teknis diganti kalimat yang jelas. */
    private static String pesanGagal(int kode, Object data) {
        Map<?, ?> m = data instanceof Map ? (Map<?, ?>) data : Map.of();
        if (kode == 401) return "Sesi berakhir. Silakan masuk lagi.";
        if (kode == 429) return "Terlalu banyak percobaan. Tunggu satu menit, lalu coba lagi.";
        if (kode >= 500) return "Server sedang bermasalah. Coba lagi sebentar lagi.";
        if (m.get("errors") instanceof Map) {
            for (Object daftar : ((Map<?, ?>) m.get("errors")).values()) {
                if (daftar instanceof List && !((List<?>) daftar).isEmpty()) return ((List<?>) daftar).get(0).toString();
            }
        }
        if (kode == 404 && !m.containsKey("message")) return "Data tidak ditemukan.";
        Object pesan = m.get("message");
        return pesan == null || pesan.toString().isEmpty() ? "Permintaan ditolak (" + kode + ")." : pesan.toString();
    }
}
