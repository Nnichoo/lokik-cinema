package lokik;

import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import lokik.model.Admin;
import lokik.model.Cetakable;
import lokik.model.Film;
import lokik.model.Format;
import lokik.model.Jadwal;
import lokik.model.Laporan;
import lokik.model.Menu;
import lokik.model.Pelanggan;
import lokik.model.Pemesanan;
import lokik.model.Pengguna;
import lokik.model.Petugas;
import lokik.model.StatusPemesanan;
import lokik.model.Studio;
import lokik.model.Tiket;
import lokik.net.Json;

/** Tes kelas model dan JSON. Tidak membutuhkan server maupun library tambahan. */
public final class UjiModel {
    private static int lulus;

    private static void sama(Object harapan, Object hasil, String apa) {
        if (!harapan.equals(hasil)) throw new AssertionError(apa + ": seharusnya " + harapan + ", ternyata " + hasil);
        lulus++;
    }

    private static void gagal(Runnable kerja, String apa) {
        try {
            kerja.run();
        } catch (IllegalArgumentException e) {
            lulus++;
            return;
        }
        throw new AssertionError(apa + ": seharusnya ditolak");
    }

    private static Studio studio(String tipe) { return Studio.buat(1, "Bioskop", "Studio 1", tipe, 6, 8, true); }

    private static Pemesanan pesanan(StatusPemesanan s, LocalDateTime mulai, LocalDateTime terpakai) {
        Film f = new Film(1, "Film Uji", 2026, "Drama", 125, "13+", false, "Sinopsis", null, "#102b34", true);
        Jadwal j = new Jadwal(1, f, studio("PREMIERE"), mulai, mulai.plusMinutes(125), 50000, true, 10, 0);
        return new Pemesanan(1, "LKK-ABCDEFGH1234", s, "Lunas", 150000, 0, terpakai, List.of("A1", "A2"), j, "Rani", List.of());
    }

    public static void main(String[] args) {
        // Polimorfisme: rumus sama, hasil mengikuti subclass.
        sama(50000L, studio("REGULAR").hitungHarga(50000), "harga regular");
        sama(75000L, studio("PREMIERE").hitungHarga(50000), "harga premiere");
        sama(100000L, studio("IMAX").hitungHarga(50000), "harga IMAX");
        sama(37502L, studio("PREMIERE").hitungHarga(25001), "pembulatan sama dengan backend");
        gagal(() -> studio("VIP"), "tipe studio asing");

        // Pewarisan: peran menentukan subclass, menu, dan halaman awal.
        Pengguna p = Pengguna.buat(1, "Rani", "r@contoh.test", "PELANGGAN", 500000);
        sama(true, p instanceof Pelanggan, "subclass pelanggan");
        sama(500000L, ((Pelanggan) p).getSaldo(), "saldo pelanggan");
        sama(true, Pengguna.buat(2, "Budi", "", "PETUGAS", 0) instanceof Petugas, "subclass petugas");
        Pengguna admin = Pengguna.buat(3, "Sari", "", "ADMIN", 0);
        sama(true, admin instanceof Admin, "subclass admin");
        sama(Menu.LAPORAN, admin.getMenu().get(0), "halaman awal admin");
        sama(false, p.getMenu().contains(Menu.KELOLA_FILM), "pelanggan tidak punya menu admin");
        gagal(() -> Pengguna.buat(4, "X", "", "BOS", 0), "peran asing");

        // Aturan pembatalan.
        LocalDateTime kini = LocalDateTime.of(2026, 12, 30, 12, 0), nanti = kini.plusHours(3);
        sama(true, pesanan(StatusPemesanan.PAID, nanti, null).bisaDibatalkan(kini), "lunas dan masih lama");
        sama(true, pesanan(StatusPemesanan.PAID, kini.plusMinutes(60), null).bisaDibatalkan(kini), "tepat 60 menit sebelum film");
        sama(false, pesanan(StatusPemesanan.PAID, kini.plusMinutes(59), null).bisaDibatalkan(kini), "kurang dari 60 menit");
        sama(false, pesanan(StatusPemesanan.PAID, nanti, kini).bisaDibatalkan(kini), "tiket sudah dipakai");
        sama(false, pesanan(StatusPemesanan.PENDING, nanti, null).bisaDibatalkan(kini), "belum dibayar");

        // Interface: dua kelas berbeda dicetak lewat tipe yang sama.
        Map<LocalDate, Long> harian = new LinkedHashMap<>();
        harian.put(kini.toLocalDate(), 150000L);
        Cetakable[] dokumen = {new Tiket(pesanan(StatusPemesanan.PAID, nanti, null)),
                new Laporan(kini.toLocalDate(), kini.toLocalDate(), 150000, 0, 2, 1, harian, Map.of("Film Uji", 2), Map.of("Studio 1", 4.2))};
        sama("tiket-LKK-ABCDEFGH1234", dokumen[0].namaBerkas(), "nama berkas tiket");
        sama(true, dokumen[0].cetak().contains("LKK-ABCDEFGH1234") && dokumen[0].cetak().contains("A1, A2"), "isi tiket");
        sama(true, dokumen[1].cetak().contains("Rp150.000") && dokumen[1].cetak().contains("4,2%"), "isi laporan");
        gagal(() -> new Tiket(pesanan(StatusPemesanan.PENDING, nanti, null)), "tiket dari pesanan belum lunas");

        // Tulisan.
        sama("Rp1.250.000", Format.rupiah(1250000), "rupiah");
        sama("-Rp50.000", Format.rupiah(-50000), "rupiah negatif");
        sama("09:59", Format.hitungMundur(599), "hitung mundur");
        sama("2 jam 5 menit", pesanan(StatusPemesanan.PAID, nanti, null).getFilm().durasiTeks(), "durasi");

        // JSON.
        String teks = "{\"a\":[1,2.5,-3],\"b\":{\"c\":null,\"d\":true},\"e\":\"baris\\n\\\"kutip\\\" \\u00e9\"}";
        Map<?, ?> m = (Map<?, ?>) Json.baca(teks);
        sama(List.of(1.0, 2.5, -3.0), m.get("a"), "larik JSON");
        sama("baris\n\"kutip\" é", m.get("e"), "teks JSON");
        sama(m, Json.baca(Json.tulis(m)), "JSON bolak-balik");
        for (String rusak : new String[] {"", "{", "[1,", "{\"a\" 1}", "[1] x", "<html>"}) gagal(() -> Json.baca(rusak), "JSON rusak " + rusak);

        System.out.println("OK: " + lulus + " pemeriksaan model lulus.");
    }
}
